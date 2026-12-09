<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Fixtures;

/** A variadic parameter: left empty by autowiring. */
final readonly class Plugins
{
    /** @var list<Mailer> */
    public array $mailers;

    public function __construct(public Clock $clock, Mailer ...$mailers)
    {
        $this->mailers = array_values($mailers);
    }
}
