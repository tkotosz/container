<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Closure;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Throwable;

/**
 * A PSR-11 container that autowires classes by their constructor types and creates each service
 * once. What autowiring can't handle gets a definition, keyed by the id asked for:
 *
 * - a class name: an alias (`Mailer::class => SmtpMailer::class`);
 * - a closure: a factory, called once with the container;
 * - any other object: returned as it is (for example a test double).
 *
 * `get()` checks first, then creates: the rules are in `Check`, which `has()` asks too.
 */
final class Container implements ContainerInterface
{
    /** @var array<string, mixed> the services created so far, by id */
    private array $services = [];

    /** @var list<string> the ids being created right now, outermost first: the dependency chain */
    private array $creating = [];

    /**
     * The container provides itself under `Container` and PSR-11's `ContainerInterface`: those
     * two ids can't have a definition.
     *
     * @param array<string, string|object> $definitions by id, usually a class or interface name
     * @throws InvalidArgumentException a definition uses one of the container's own ids
     */
    public function __construct(private readonly array $definitions = [])
    {
        foreach ([self::class, ContainerInterface::class] as $id) {
            if (array_key_exists($id, $definitions)) {
                throw new InvalidArgumentException(
                    sprintf('%s is the container itself: it can\'t have a definition', $id),
                );
            }
            $this->services[$id] = $this;
        }
    }

    /**
     * The service for an id: created on the first call, the same one afterwards.
     *
     * @template T of object
     * @param class-string<T>|string $id
     * @return ($id is class-string<T> ? T : mixed)
     * @throws NotFound nothing is defined under the id, and it can't be autowired
     * @throws CannotBuild creating the service, or one of its dependencies, failed
     */
    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->services)) {
            return $this->services[$id];
        }

        return $this->services[$id] = array_key_exists($id, $this->definitions)
            ? $this->fromDefinition($id)
            : $this->autowire($id);
    }

    /**
     * Whether `get()` would succeed, checked without creating anything. When true, `get()` fails
     * only if a constructor or a factory throws.
     */
    public function has(string $id): bool
    {
        return $this->check()->problem($id) === null;
    }

    private function check(): Check
    {
        return new Check($this->definitions, $this->services, $this->creating);
    }

    private function fromDefinition(string $id): mixed
    {
        $problem = $this->check()->problem($id);
        if ($problem !== null) {
            throw $problem->exception($this->creating);
        }
        $definition = $this->definitions[$id];

        $this->creating[] = $id;
        try {
            $service = match (true) {
                is_string($definition) => $this->get($definition),
                $definition instanceof Closure => $this->call($definition),
                default => $definition,
            };
            // what a factory returns is known only now
            if ((class_exists($id) || interface_exists($id)) && !$service instanceof $id) {
                throw CannotBuild::because($this->creating, 'its definition gives ' . get_debug_type($service));
            }

            return $service;
        } finally {
            array_pop($this->creating);
        }
    }

    private function autowire(string $class): object
    {
        $arguments = $this->check()->arguments($class);
        if ($arguments instanceof Problem) {
            throw $arguments->exception($this->creating);
        }

        $this->creating[] = $class;
        try {
            return $this->instantiate($class, array_map(
                fn (?string $id): mixed => $id === null ? null : $this->get($id),
                $arguments,
            ));
        } finally {
            array_pop($this->creating);
        }
    }

    /** @param array<string, mixed> $arguments by parameter name */
    private function instantiate(string $class, array $arguments): object
    {
        try {
            return new $class(...$arguments);
        } catch (Throwable $e) {
            throw CannotBuild::because($this->creating, 'its constructor failed: ' . $e->getMessage(), $e);
        }
    }

    private function call(Closure $factory): mixed
    {
        try {
            return $factory($this);
        } catch (CannotBuild $e) {
            // a service the factory asked for can't be created: the message shows the chain already
            throw $e;
        } catch (NotFound $e) {
            // a service the factory asked for is missing: not "not found" for the one asked for (PSR-11)
            throw new CannotBuild($e->getMessage(), previous: $e);
        } catch (Throwable $e) {
            throw CannotBuild::because($this->creating, 'its definition failed: ' . $e->getMessage(), $e);
        }
    }
}
