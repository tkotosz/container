<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A parameter with no type and no default: it takes null. */
final class Untyped
{
    /** @param mixed $value */
    public function __construct(public $value)
    {
    }
}
