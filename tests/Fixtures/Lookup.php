<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

use Psr\Container\ContainerInterface;
use Tkotosz\Container\Container;

/** Depends on the container itself, by its class and by PSR-11's interface. */
final readonly class Lookup
{
    public function __construct(public Container $container, public ContainerInterface $psr)
    {
    }
}
