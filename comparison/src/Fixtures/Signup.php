<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison\Fixtures;

/** Depends on the Mailer interface: autowired once Mailer is defined. */
final readonly class Signup
{
    public function __construct(public Mailer $mailer, public ?Clock $clock = null)
    {
    }
}
