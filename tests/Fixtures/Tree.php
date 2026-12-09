<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Circular dependency broken by a nullable parameter: a Seed if one is available, null otherwise. */
final readonly class Tree
{
    public function __construct(public ?Seed $seed = null)
    {
    }
}
