<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Needs a Rock, closing the cycle. */
final readonly class Scissors
{
    public function __construct(public Rock $rock)
    {
    }
}
