<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** An enum: has no constructor to call, needs a definition. */
enum Status
{
    case Active;
}
