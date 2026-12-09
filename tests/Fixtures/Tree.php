<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Half of a cycle that need not be one: a seed if there is one, null otherwise. */
final readonly class Tree
{
    public function __construct(public ?Seed $seed = null)
    {
    }
}
