<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A Seed if one is available, null otherwise: for a check made while a Tree is being created. */
final readonly class Garden
{
    public function __construct(public ?Seed $seed)
    {
    }
}
