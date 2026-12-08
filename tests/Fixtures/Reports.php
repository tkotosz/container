<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Needs what needs a definition: the chain of an error. */
final readonly class Reports
{
    public function __construct(public Database $database)
    {
    }
}
