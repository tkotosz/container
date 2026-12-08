<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Types;

use Psr\Container\ContainerInterface;
use Tkotosz\Container\Container;
use Tkotosz\Container\Tests\Fixtures\Greeter;
use Tkotosz\Container\Tests\Fixtures\Mailer;

use function PHPStan\Testing\assertType;

// What PHPStan reads from get(): the class or interface asked for, by its name; anything else is mixed.
function typed(Container $container, ContainerInterface $psr, string $name): void
{
    assertType(Greeter::class, $container->get(Greeter::class));
    assertType(Mailer::class, $container->get(Mailer::class));
    assertType('mixed', $container->get('database.dsn'));
    assertType('mixed', $container->get($name));
    assertType('mixed', $psr->get(Greeter::class)); // PSR-11's own interface says nothing more
}
