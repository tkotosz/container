<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

/** Nothing is defined under the id, and the container can't autowire it. */
final class NotFound extends RuntimeException implements NotFoundExceptionInterface
{
}
