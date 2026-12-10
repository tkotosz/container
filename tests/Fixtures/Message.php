<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A class others extend: the parent of Reply and Note. Its parameter typed `?self` is a Message. */
class Message
{
    public function __construct(public readonly ?self $quoted = null)
    {
    }
}
