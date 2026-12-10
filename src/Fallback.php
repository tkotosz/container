<?php

declare(strict_types=1);

namespace Tkotosz\Container;

/**
 * What a constructor parameter gets when the container can't give it a service: its default
 * (left out, so PHP uses it), or null.
 *
 * @internal used by Check; not part of the package's API
 */
enum Fallback
{
    case Default;
    case Null;
}
