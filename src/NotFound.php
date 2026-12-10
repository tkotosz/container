<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

/** Nothing is defined under the id, and the container can't autowire it. */
final class NotFound extends RuntimeException implements NotFoundExceptionInterface
{
    /** @param list<string> $chain the ids that led here, the one not found last */
    public static function because(array $chain, string $reason): self
    {
        return new self(sprintf('Nothing for %s: %s', implode(' → ', $chain), $reason));
    }
}
