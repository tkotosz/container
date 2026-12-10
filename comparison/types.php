<?php

declare(strict_types=1);

// What PHPStan (no extension) reads from get(Greeter::class): `vendor/bin/phpstan analyse -c types.neon`.

use Tkotosz\Container\Comparison\Fixtures\Greeter;

function tkotosz(Tkotosz\Container\Container $c): void { PHPStan\dumpType($c->get(Greeter::class)); }
function phpDi(DI\Container $c): void { PHPStan\dumpType($c->get(Greeter::class)); }
function phpDiMake(DI\Container $c): void { PHPStan\dumpType($c->make(Greeter::class)); }
function league(League\Container\Container $c): void { PHPStan\dumpType($c->get(Greeter::class)); }
function illuminate(Illuminate\Container\Container $c): void { PHPStan\dumpType($c->get(Greeter::class)); }
function illuminateMake(Illuminate\Container\Container $c): void { PHPStan\dumpType($c->make(Greeter::class)); }
function symfony(Symfony\Component\DependencyInjection\ContainerBuilder $c): void { PHPStan\dumpType($c->get(Greeter::class)); }
function psr(Psr\Container\ContainerInterface $c): void { PHPStan\dumpType($c->get(Greeter::class)); }
