<?php

declare(strict_types=1);

namespace Tkotosz\Container;

/**
 * Why `get()` can't give a service: the reason, and the chain from the id asked for down to the
 * one with the problem. It becomes the exception `get()` throws.
 *
 * @internal used by Container and Check; not part of the package's API
 */
final readonly class Problem
{
    /** @param non-empty-list<string> $chain */
    private function __construct(private bool $notFound, private array $chain, private string $reason)
    {
    }

    /** The id is not defined, and it can't be autowired. */
    public static function nothingFor(string $id, string $reason): self
    {
        return new self(true, [$id], $reason);
    }

    public static function cannotBuild(string $id, string $reason): self
    {
        return new self(false, [$id], $reason);
    }

    public static function needsItself(string $id): self
    {
        return self::cannotBuild($id, 'it needs itself');
    }

    /** The same problem, met while checking a service that needs the id. */
    public function from(string $id): self
    {
        return new self($this->notFound, [$id, ...$this->chain], $this->reason);
    }

    /**
     * NotFound only when the id asked for is the one missing: a missing dependency is a
     * CannotBuild (PSR-11).
     *
     * @param list<string> $creating the ids being created when `get()` was called
     */
    public function exception(array $creating): NotFound|CannotBuild
    {
        $chain = [...$creating, ...$this->chain];

        return match (true) {
            !$this->notFound => CannotBuild::because($chain, $this->reason),
            count($this->chain) === 1 => NotFound::because($chain, $this->reason),
            default => CannotBuild::missing($chain, $this->reason),
        };
    }
}
