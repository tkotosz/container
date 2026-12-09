<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Built from its constructor: a class it is given, a string left to its default. */
final readonly class Greeter
{
    public function __construct(public Clock $clock, public string $greeting = 'Hello')
    {
    }
}
