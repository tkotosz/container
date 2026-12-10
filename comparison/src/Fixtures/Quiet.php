<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison\Fixtures;

/** A nullable parameter: a Mailer if one is defined, null otherwise. */
final readonly class Quiet
{
    public function __construct(public ?Mailer $mailer)
    {
    }
}
