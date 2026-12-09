<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** The other half: needs a Tree. */
final readonly class Seed
{
    public function __construct(public Tree $tree)
    {
    }
}
