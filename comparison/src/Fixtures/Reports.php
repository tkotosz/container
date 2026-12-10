<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison\Fixtures;

/** Depends on Database, which needs a definition: for errors showing the chain. */
final readonly class Reports
{
    public function __construct(public Database $database)
    {
    }
}
