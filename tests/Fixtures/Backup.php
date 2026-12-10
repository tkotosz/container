<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** Needs a Clock, then a Database (which needs a definition). */
final readonly class Backup
{
    public function __construct(public Clock $clock, public Database $database)
    {
    }
}
