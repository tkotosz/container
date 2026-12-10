<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Psr\Container\ContainerExceptionInterface;
use RuntimeException;
use Throwable;

/**
 * Creating a service or one of its dependencies failed: a parameter with no value, a circular
 * dependency, a definition giving the wrong type, a missing dependency, or a constructor or
 * factory that threw. The message shows the dependency chain (`Api → CreateUser → Users`).
 */
final class CannotBuild extends RuntimeException implements ContainerExceptionInterface
{
    /** @param list<string> $chain the ids that led here, the one that failed last */
    public static function because(array $chain, string $reason, ?Throwable $previous = null): self
    {
        return new self(sprintf('Cannot build %s: %s', implode(' → ', $chain), $reason), previous: $previous);
    }

    /** @param list<string> $chain the ids that led here, the missing dependency last */
    public static function missing(array $chain, string $reason): self
    {
        return new self(sprintf('Nothing for %s: %s', implode(' → ', $chain), $reason));
    }
}
