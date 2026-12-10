<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Closure;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use Throwable;

/**
 * A PSR-11 container that autowires classes by their constructor types and creates each service
 * once. What autowiring can't handle gets a definition, keyed by the id asked for:
 *
 * - a class name: an alias (`Mailer::class => SmtpMailer::class`);
 * - a closure: a factory, called once with the container;
 * - any other object: returned as it is (for example a test double).
 *
 * Errors show the dependency chain that led to them (`Api → CreateUser → Users`).
 */
final class Container implements ContainerInterface
{
    /** @var array<string, mixed> the services created so far, by id */
    private array $built = [];

    /** @var list<string> the ids being created right now, outermost first: the dependency chain */
    private array $building = [];

    /**
     * The container provides itself under `Container` and PSR-11's `ContainerInterface`, unless
     * the definitions use those ids.
     *
     * @param array<string, string|object> $definitions by id, usually a class or interface name
     */
    public function __construct(private readonly array $definitions = [])
    {
        foreach ([self::class, ContainerInterface::class] as $name) {
            if (!array_key_exists($name, $definitions)) {
                $this->built[$name] = $this;
            }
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
        if (array_key_exists($id, $this->built)) {
            return $this->built[$id];
        }
        if (in_array($id, $this->building, true)) {
            throw new CannotBuild(sprintf('Cannot build %s: it needs itself', self::chain([...$this->building, $id])));
        }
        $this->building[] = $id;
        try {
            $entry = array_key_exists($id, $this->definitions) ? $this->defined($this->definitions[$id]) : $this->construct($id);
            if (self::isType($id) && !$entry instanceof $id) {
                throw new CannotBuild(sprintf('Cannot build %s: its definition gives %s', self::chain($this->building), get_debug_type($entry)));
            }
        } catch (NotFound $e) {
            // a missing dependency: the id asked for exists, so it is not "not found" (PSR-11)
            throw count($this->building) > 1 ? new CannotBuild($e->getMessage(), previous: $e) : $e;
        } finally {
            array_pop($this->building);
        }

        return $this->built[$id] = $entry;
    }

    /**
     * Whether `get()` would succeed, checked without creating anything: it follows aliases,
     * checks that definitions match the id's type, and checks constructors down the dependency
     * chain. When true, `get()` fails only if a constructor or a factory closure throws.
     */
    public function has(string $id): bool
    {
        $known = [];

        return $this->buildable($id, [], $known);
    }

    private function defined(string|object $definition): mixed
    {
        if (is_string($definition)) {
            return $this->get($definition);
        }
        if (!$definition instanceof Closure) {
            return $definition;
        }
        try {
            return $definition($this);
        } catch (CannotBuild $e) {
            // a dependency the closure asked for failed: its message already shows the chain
            throw $e;
        } catch (Throwable $e) {
            throw new CannotBuild(sprintf('Cannot build %s: its definition failed: %s', self::chain($this->building), $e->getMessage()), previous: $e);
        }
    }

    private function construct(string $id): object
    {
        if (!class_exists($id)) {
            throw new NotFound(sprintf('Nothing for %s: %s', self::chain($this->building), interface_exists($id)
                ? 'an interface needs a definition'
                : 'no class has that name, and there is no definition of it'));
        }
        $class = new ReflectionClass($id);
        if (!$class->isInstantiable()) {
            throw new NotFound(sprintf('Nothing for %s: %s', self::chain($this->building), $class->isEnum()
                ? 'an enum needs a definition'
                : 'an abstract class, or one with no public constructor, needs a definition'));
        }
        $arguments = [];
        $known = [];
        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            $dependency = self::dependency($parameter);
            if ($parameter->isVariadic()) {
                continue;
            } elseif ($dependency !== null && $this->buildable($dependency, array_fill_keys($this->building, true), $known)) {
                $arguments[$parameter->getName()] = $this->get($dependency);
            } elseif ($parameter->isDefaultValueAvailable()) {
                continue;
            } elseif ($parameter->allowsNull()) {
                $arguments[$parameter->getName()] = null;
            } elseif ($dependency !== null) {
                // throws, and the error says what is missing further down
                $arguments[$parameter->getName()] = $this->get($dependency);
            } else {
                throw new CannotBuild(sprintf('Cannot build %s: its parameter $%s (%s) has no default value: give the class a definition', self::chain($this->building), $parameter->getName(), $parameter->getType() ?? 'with no type'));
            }
        }
        try {
            return $class->newInstanceArgs($arguments);
        } catch (Throwable $e) {
            throw new CannotBuild(sprintf('Cannot build %s: its constructor failed: %s', self::chain($this->building), $e->getMessage()), previous: $e);
        }
    }

    /**
     * Whether `get()` would succeed for the id, decided the same way `get()` creates it. An id
     * already in `$seen` is a circular dependency, so it is not available. A factory closure
     * always counts as available: what it returns is known only once it runs.
     *
     * `$known` keeps the answers found during one check, so a class that many others need is
     * looked at once, not once for each path leading to it. An answer is kept only when it didn't
     * depend on the dependency chain (no id in `$seen` was met on the way), because then it is the
     * same from every path. It is kept for one check only: the next check starts from another
     * chain, and a factory closure can run a check in the middle of creating a service.
     *
     * @param array<string, true> $seen the ids in the dependency chain leading here
     * @param array<string, bool> $known the answers found so far in this check, by id
     * @param bool $dependsOnChain set to true when the answer depended on an id in `$seen`
     */
    private function buildable(string $id, array $seen, array &$known, bool &$dependsOnChain = false): bool
    {
        if (array_key_exists($id, $this->built)) {
            return true;
        }
        if (isset($seen[$id])) {
            $dependsOnChain = true;

            return false;
        }
        if (array_key_exists($id, $known)) {
            return $known[$id];
        }
        $metChain = false;
        $buildable = $this->check($id, [...$seen, $id => true], $known, $metChain);
        if ($metChain) {
            $dependsOnChain = true;
        } else {
            $known[$id] = $buildable;
        }

        return $buildable;
    }

    /**
     * What `buildable()` answers for an id it has no answer for yet: its definition, or its
     * constructor's parameters.
     *
     * @param array<string, true> $seen the ids in the dependency chain, this one included
     * @param array<string, bool> $known
     */
    private function check(string $id, array $seen, array &$known, bool &$dependsOnChain): bool
    {
        if (array_key_exists($id, $this->definitions)) {
            $definition = $this->definitions[$id];
            if (is_string($definition)) {
                return $this->buildable($definition, $seen, $known, $dependsOnChain)
                    && (!self::isType($id) || !self::isType($definition) || is_a($definition, $id, true));
            }

            return $definition instanceof Closure || !self::isType($id) || $definition instanceof $id;
        }
        if (!class_exists($id) || !new ReflectionClass($id)->isInstantiable()) {
            return false;
        }
        foreach (new ReflectionClass($id)->getConstructor()?->getParameters() ?? [] as $parameter) {
            $dependency = self::dependency($parameter);
            $given = $dependency !== null && $this->buildable($dependency, $seen, $known, $dependsOnChain);
            if (!$given && !$parameter->isVariadic() && !$parameter->isDefaultValueAvailable() && !$parameter->allowsNull()) {
                return false;
            }
        }

        return true;
    }

    /** Whether the id is a class or interface name, so its service must be an instance of it. */
    private static function isType(string $name): bool
    {
        return class_exists($name) || interface_exists($name);
    }

    /** The class or interface of a parameter's type, when the type is a single one (`Users`, `?Users`, `self`, `parent`). */
    private static function dependency(ReflectionParameter $parameter): ?string
    {
        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
            return null;
        }

        return match ($type->getName()) {
            'self' => $parameter->getDeclaringClass()?->getName(),
            'parent' => ($parameter->getDeclaringClass()?->getParentClass() ?: null)?->getName(),
            default => $type->getName(),
        };
    }

    /** @param list<string> $names */
    private static function chain(array $names): string
    {
        return implode(' → ', $names);
    }
}
