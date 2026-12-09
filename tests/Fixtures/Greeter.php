<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Autowired: gets a Clock, and keeps the default for the string. */
final readonly class Greeter
{
    public function __construct(public Clock $clock, public string $greeting = 'Hello')
    {
    }
}
