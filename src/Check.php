<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;

/**
 * What `get()` would do for an id, decided without creating anything: the container's rules,
 * written once. `has()` asks for the problem; `get()` asks first, then creates.
 *
 * A check starts from the ids being created at that moment, and is used for one call.
 *
 * @internal used by Container; not part of the package's API
 */
final class Check
{
    /** @var array<string, Problem|null> the answers that don't depend on how the id was reached */
    private array $known = [];

    /** how many times an id in the chain was met (a cycle) */
    private int $cyclesMet = 0;

    /**
     * @param array<string, string|object> $definitions
     * @param array<string, mixed> $services the services created so far, by id
     * @param list<string> $chain the ids being created or checked, outermost first
     */
    public function __construct(
        private readonly array $definitions,
        private readonly array $services,
        private array $chain,
    ) {
    }

    /** What stops `get()` from giving the id, or null when nothing does (a constructor or a factory may still throw). */
    public function problem(string $id): ?Problem
    {
        if (array_key_exists($id, $this->services)) {
            return null;
        }
        if (in_array($id, $this->chain, true)) {
            $this->cyclesMet++;

            return Problem::needsItself($id);
        }
        if (array_key_exists($id, $this->known)) {
            return $this->known[$id];
        }

        // A class many others need is checked once, not once for each path leading to it. An
        // answer is kept only when no cycle was met on the way: then every path gives the same one.
        $cyclesBefore = $this->cyclesMet;
        $this->chain[] = $id;
        if (array_key_exists($id, $this->definitions)) {
            $problem = $this->definitionProblem($id, $this->definitions[$id]);
        } else {
            $arguments = $this->autowiring($id);
            $problem = $arguments instanceof Problem ? $arguments : null;
        }
        array_pop($this->chain);
        if ($this->cyclesMet === $cyclesBefore) {
            $this->known[$id] = $problem;
        }

        return $problem;
    }

    /**
     * What `get()` passes to the constructor of a class with no definition, or what stops it.
     *
     * @return array<string, string|null>|Problem by parameter name: the id of the service to
     *     pass, or null; a parameter keeping its default is left out
     */
    public function arguments(string $class): array|Problem
    {
        if (in_array($class, $this->chain, true)) {
            return Problem::needsItself($class);
        }
        $this->chain[] = $class;
        $arguments = $this->autowiring($class);
        array_pop($this->chain);

        return $arguments;
    }

    /**
     * An alias must lead to something `get()` can give, and a definition must give an instance of
     * the id when the id is a class or interface. What a factory returns is known only once it runs.
     */
    private function definitionProblem(string $id, string|object $definition): ?Problem
    {
        if ($definition instanceof Closure) {
            return null;
        }
        if (is_string($definition)) {
            $problem = $this->problem($definition);
            if ($problem !== null) {
                return $problem->from($id);
            }
        }
        if (
            !self::isType($id)
            || (is_string($definition) && !self::isType($definition))
            || is_a($definition, $id, true)
        ) {
            return null;
        }

        return Problem::cannotBuild(
            $id,
            'its definition gives ' . (is_string($definition) ? $definition : get_debug_type($definition)),
        );
    }

    /**
     * The constructor arguments for a class, the last id in the chain, or what stops it.
     *
     * @return array<string, string|null>|Problem
     */
    private function autowiring(string $class): array|Problem
    {
        $reflection = self::autowirable($class);
        if ($reflection instanceof Problem) {
            return $reflection;
        }
        $arguments = [];
        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $argument = $this->argument($class, $parameter);
            if ($argument instanceof Problem) {
                return $argument;
            }
            if ($argument !== Fallback::Default) {
                $arguments[$parameter->getName()] = $argument === Fallback::Null ? null : $argument;
            }
        }

        return $arguments;
    }

    /**
     * What a constructor parameter gets, the first that fits: the service of its class or
     * interface, its default (a variadic parameter is left empty), or null. Otherwise the
     * problem: what is missing further down, or the parameter itself.
     *
     * @return string|Fallback|Problem the id of the service to pass, a fallback, or the problem
     */
    private function argument(string $class, ReflectionParameter $parameter): string|Fallback|Problem
    {
        if ($parameter->isVariadic()) {
            return Fallback::Default;
        }
        $dependency = self::classOf($parameter);
        $problem = $dependency === null ? null : $this->problem($dependency);
        if ($dependency !== null && $problem === null) {
            return $dependency;
        }
        if ($parameter->isDefaultValueAvailable()) {
            return Fallback::Default;
        }
        if ($parameter->getType()?->allowsNull() ?? true) {
            return Fallback::Null;
        }

        return $problem?->from($class) ?? Problem::cannotBuild($class, sprintf(
            'its parameter $%s (%s) has no default value: give the class a definition',
            $parameter->getName(),
            $parameter->getType(),
        ));
    }

    /**
     * The class to autowire, or what stops it: the id must name a class with a public constructor.
     *
     * @return ReflectionClass<object>|Problem
     */
    private static function autowirable(string $id): ReflectionClass|Problem
    {
        if (interface_exists($id)) {
            return Problem::nothingFor($id, 'an interface needs a definition');
        }
        if (!class_exists($id)) {
            return Problem::nothingFor($id, 'no class has that name, and there is no definition of it');
        }
        $class = new ReflectionClass($id);
        if ($class->isEnum()) {
            return Problem::nothingFor($id, 'an enum needs a definition');
        }
        if (!$class->isInstantiable()) {
            return Problem::nothingFor($id, 'an abstract class, or one with no public constructor, needs a definition');
        }

        return $class;
    }

    private static function isType(string $name): bool
    {
        return class_exists($name) || interface_exists($name);
    }

    /** The class or interface a parameter's type names, when it names a single one (`Mailer`, `?Mailer`, `self`, `parent`). */
    private static function classOf(ReflectionParameter $parameter): ?string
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
}
