<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use Psr\Container\ContainerInterface;
use Tkotosz\Container\Comparison\Fixtures\Chicken;
use Tkotosz\Container\Comparison\Fixtures\Clock;
use Tkotosz\Container\Comparison\Fixtures\Database;
use Tkotosz\Container\Comparison\Fixtures\Egg;
use Tkotosz\Container\Comparison\Fixtures\Greeter;
use Tkotosz\Container\Comparison\Fixtures\Mailer;
use Tkotosz\Container\Comparison\Fixtures\Quiet;
use Tkotosz\Container\Comparison\Fixtures\Reports;
use Tkotosz\Container\Comparison\Fixtures\Signup;

/** The same questions, asked of each container. */
final class Questions
{
    /** @return array<string, Question> by key */
    public static function all(): array
    {
        return [
            'autowires' => new Question(
                'creates a class from its constructor, with no configuration',
                [Greeter::class, Clock::class],
                static fn (ContainerInterface $c): string => $c->get(Greeter::class) instanceof Greeter ? 'yes' : 'no',
            ),
            'shared' => new Question(
                'gives the same object each time',
                [Greeter::class, Clock::class],
                static fn (ContainerInterface $c): string => $c->get(Greeter::class) === $c->get(Greeter::class)
                    ? 'yes'
                    : 'no',
            ),
            'has' => new Question(
                'has() for a class it can create, with no configuration',
                [Greeter::class, Clock::class],
                static fn (ContainerInterface $c): string => $c->has(Greeter::class) ? 'true' : 'false',
            ),
            'has-unbuildable' => new Question(
                'has() for a class it cannot create (a `string` with no default, further down)',
                [Reports::class, Database::class],
                static fn (ContainerInterface $c): string => $c->has(Reports::class) ? 'true' : 'false',
            ),
            'get-unbuildable' => new Question(
                'get() for that class',
                [Reports::class, Database::class],
                static fn (ContainerInterface $c): string => 'creates a ' . get_debug_type($c->get(Reports::class)),
            ),
            'cycle' => new Question(
                'a cycle',
                [Chicken::class, Egg::class],
                static fn (ContainerInterface $c): string => 'creates a ' . get_debug_type($c->get(Chicken::class)),
            ),
            'interface' => new Question(
                'an interface with no definition',
                [],
                static fn (ContainerInterface $c): string => 'gives a ' . get_debug_type($c->get(Mailer::class)),
            ),
            'needs-interface' => new Question(
                'a class needing that interface',
                [Signup::class, Clock::class],
                static fn (ContainerInterface $c): string => 'creates a ' . get_debug_type($c->get(Signup::class)),
            ),
            'nullable' => new Question(
                'a parameter taking null, nothing for it (?Mailer)',
                [Quiet::class],
                static function (ContainerInterface $c): string {
                    $quiet = $c->get(Quiet::class);
                    assert($quiet instanceof Quiet);

                    return 'passes ' . get_debug_type($quiet->mailer);
                },
            ),
        ];
    }
}
