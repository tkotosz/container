<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Circular dependency, other half: needs a Chicken. */
final readonly class Egg
{
    public function __construct(public Chicken $chicken)
    {
    }
}
