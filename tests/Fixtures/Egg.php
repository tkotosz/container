<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** The other half of a cycle. */
final readonly class Egg
{
    public function __construct(public Chicken $chicken)
    {
    }
}
