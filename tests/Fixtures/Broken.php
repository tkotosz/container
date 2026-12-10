<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

use RuntimeException;

/** A constructor that fails. */
final class Broken
{
    public function __construct()
    {
        throw new RuntimeException('no connection');
    }
}
