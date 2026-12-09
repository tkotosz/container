<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Psr\Container\ContainerInterface;

/**
 * Builds an application's objects, each once. A class is built from its constructor: a parameter
 * typed with a class or an interface gets the container's entry for it; otherwise its default
 * value, or null when it takes null. What that can't build has a definition, by the name asked
 * for:
 *
 * - a class name: that class is built instead (`Mailer::class => SmtpMailer::class`);
 * - a closure: called once with the container, its result the entry;
 * - any other object: the entry, as it is (a test replacing a part).
 *
 * A failure names the chain of entries that led to it (`Api → CreateUser → Users`).
 */
final class Container implements ContainerInterface
{
    /** @var array<string, mixed> each entry built, by name */
    private array $built = [];

    /** @var list<string> the entries being built, the first asked for first */
    private array $building = [];

    /**
     * The container is an entry itself, as `Container` and as PSR-11's `ContainerInterface`,
     * unless a definition gives those names something else.
     *
     * @param array<string, string|object> $definitions by the name asked for: a class or an interface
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
     * The entry for a name, built the first time it is asked for.
     *
     * @template T of object
     * @param class-string<T>|string $id
     * @return ($id is class-string<T> ? T : mixed)
     * @throws NotFound nothing for the name: no definition, and no class it can build
     * @throws CannotBuild the entry, or one it needs, could not be built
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
            // something an entry needs, missing: the entry asked for is there, but can't be built
            throw count($this->building) > 1 ? new CannotBuild($e->getMessage(), previous: $e) : $e;
        } finally {
            array_pop($this->building);
        }

        return $this->built[$id] = $entry;
    }

    /**
     * Whether `get()` gives an entry for the name, found without building anything: an entry
     * already built, a definition that gives one, or a class whose constructor gets what it
     * needs. When true, `get()` fails only if a constructor or a closure fails.
     */
    public function has(string $id): bool
    {
        return $this->buildable($id, []);
    }

    private function defined(string|object $definition): mixed
    {
        if (is_string($definition)) {
            return $this->get($definition);
        }
        if (!$definition instanceof \Closure) {
            return $definition;
        }
        try {
            return $definition($this);
        } catch (CannotBuild $e) {
            // an entry the closure asked for: its own message names the chain
            throw $e;
        } catch (\Throwable $e) {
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
        $class = new \ReflectionClass($id);
        if (!$class->isInstantiable()) {
            throw new NotFound(sprintf('Nothing for %s: an abstract class, or one with no public constructor, needs a definition', self::chain($this->building)));
        }
        $arguments = [];
        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            $dependency = self::dependency($parameter);
            if ($parameter->isVariadic()) {
                continue;
            } elseif ($dependency !== null && $this->buildable($dependency, array_fill_keys($this->building, true))) {
                $arguments[$parameter->getName()] = $this->get($dependency);
            } elseif ($parameter->isDefaultValueAvailable()) {
                continue;
            } elseif ($parameter->allowsNull()) {
                $arguments[$parameter->getName()] = null;
            } elseif ($dependency !== null) {
                // it fails, naming what is missing further down
                $arguments[$parameter->getName()] = $this->get($dependency);
            } else {
                throw new CannotBuild(sprintf('Cannot build %s: its parameter $%s (%s) has no default value: give the class a definition', self::chain($this->building), $parameter->getName(), $parameter->getType() ?? 'with no type'));
            }
        }
        try {
            return $class->newInstanceArgs($arguments);
        } catch (\Throwable $e) {
            throw new CannotBuild(sprintf('Cannot build %s: its constructor failed: %s', self::chain($this->building), $e->getMessage()), previous: $e);
        }
    }

    /**
     * Whether `get()` gives an entry for the name, the way `get()` would build it. A name already
     * on the way is not: needing it again is a cycle, and `get()` names it. A closure's result is
     * known only once it runs, so a closure counts as giving an entry.
     *
     * @param array<string, true> $seen the names on the way here
     */
    private function buildable(string $id, array $seen): bool
    {
        if (array_key_exists($id, $this->built)) {
            return true;
        }
        if (isset($seen[$id])) {
            return false;
        }
        if (array_key_exists($id, $this->definitions)) {
            $definition = $this->definitions[$id];
            if (is_string($definition)) {
                return $this->buildable($definition, [...$seen, $id => true])
                    && (!self::isType($id) || !self::isType($definition) || is_a($definition, $id, true));
            }

            return $definition instanceof \Closure || !self::isType($id) || $definition instanceof $id;
        }
        if (!class_exists($id) || !new \ReflectionClass($id)->isInstantiable()) {
            return false;
        }
        foreach (new \ReflectionClass($id)->getConstructor()?->getParameters() ?? [] as $parameter) {
            $dependency = self::dependency($parameter);
            $given = $dependency !== null && $this->buildable($dependency, [...$seen, $id => true]);
            if (!$given && !$parameter->isVariadic() && !$parameter->isDefaultValueAvailable() && !$parameter->allowsNull()) {
                return false;
            }
        }

        return true;
    }

    /** Whether the name is a class or an interface: its entry must be an instance of it. */
    private static function isType(string $name): bool
    {
        return class_exists($name) || interface_exists($name);
    }

    /** The class or interface a parameter's type names, if it names one only (`Users`, `?Users`). */
    private static function dependency(\ReflectionParameter $parameter): ?string
    {
        $type = $parameter->getType();
        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
            return null;
        }

        return $type->getName() === 'self' ? $parameter->getDeclaringClass()?->getName() : $type->getName();
    }

    /** @param list<string> $names */
    private static function chain(array $names): string
    {
        return implode(' → ', $names);
    }
}
