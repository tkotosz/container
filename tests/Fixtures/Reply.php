<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A parameter typed `parent`: gets a Message. */
final class Reply extends Message
{
    public function __construct(public readonly parent $original)
    {
        parent::__construct();
    }
}
