<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** One half of a cycle. */
final readonly class Chicken
{
    public function __construct(public Egg $egg)
    {
    }
}
