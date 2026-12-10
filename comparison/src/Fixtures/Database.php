<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison\Fixtures;

/** Needs a string with no default: can't be autowired, needs a definition. */
final readonly class Database
{
    public function __construct(public string $dsn)
    {
    }
}
