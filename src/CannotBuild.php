<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Psr\Container\ContainerExceptionInterface;
use RuntimeException;

/**
 * Creating a service or one of its dependencies failed: a parameter with no value, a circular
 * dependency, a definition giving the wrong type, or a constructor or factory that threw. The
 * message shows the dependency chain (`Api → CreateUser → Users`).
 */
final class CannotBuild extends RuntimeException implements ContainerExceptionInterface
{
}
