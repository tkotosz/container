<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A three-class cycle, broken here: a Paper if one is available, null otherwise. */
final readonly class Rock
{
    public function __construct(public ?Paper $paper = null)
    {
    }
}
