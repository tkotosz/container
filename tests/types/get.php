<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests\Types;

use Psr\Container\ContainerInterface;
use Tkotosz\Container\Container;
use Tkotosz\Container\Tests\Fixtures\Greeter;
use Tkotosz\Container\Tests\Fixtures\Mailer;

use function PHPStan\Testing\assertType;

// get(X::class) is an X for PHPStan; any other id is mixed.
function typed(Container $container, ContainerInterface $psr, string $name): void
{
    assertType(Greeter::class, $container->get(Greeter::class));
    assertType(Mailer::class, $container->get(Mailer::class));
    assertType('mixed', $container->get('database.dsn'));
    assertType('mixed', $container->get($name));
    assertType('mixed', $psr->get(Greeter::class)); // PSR-11's own interface is untyped
}
