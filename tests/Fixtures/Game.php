<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Needs a Rock and a Paper: seen from the Rock, a Paper is not available; seen from here, it is. */
final readonly class Game
{
    public function __construct(public Rock $rock, public Paper $paper)
    {
    }
}
