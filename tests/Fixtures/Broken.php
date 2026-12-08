<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A constructor that fails. */
final class Broken
{
    public function __construct()
    {
        throw new \RuntimeException('no connection');
    }
}
