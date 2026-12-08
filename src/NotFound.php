<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Psr\Container\NotFoundExceptionInterface;

/** Nothing the container can give for a name: no definition, and not a class it can build. */
final class NotFound extends \RuntimeException implements NotFoundExceptionInterface
{
}
