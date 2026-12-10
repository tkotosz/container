<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Needs Scissors. */
final readonly class Paper
{
    public function __construct(public Scissors $scissors)
    {
    }
}
