<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A default first, then a class: the class is still given. */
final readonly class Welcome
{
    public function __construct(public string $greeting = 'Hello', public ?Clock $clock = null)
    {
    }
}
