<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Circular dependency, one half: needs an Egg. */
final readonly class Chicken
{
    public function __construct(public Egg $egg)
    {
    }
}
