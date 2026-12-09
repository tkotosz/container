<?php

declare(strict_types=1);

namespace Tkotosz\Container;

use Psr\Container\ContainerExceptionInterface;

/**
 * An entry the container could not build, with the chain of entries that led to it
 * (`Api → CreateUser → Users`): a parameter given nothing, a cycle, a definition that failed or
 * gave something other than the class asked for.
 */
final class CannotBuild extends \RuntimeException implements ContainerExceptionInterface
{
}
