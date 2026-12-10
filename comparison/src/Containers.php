<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use DI\Container as PhpDi;
use Illuminate\Container\Container as Illuminate;
use League\Container\Container as League;
use League\Container\ReflectionContainer;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Tkotosz\Container\Container;

/**
 * Each container as it comes, given what it needs to create classes from their constructors and
 * nothing more. Symfony's is the one that needs each class registered (autowired) and compiled
 * first: it is given the classes a question asks for, and compiling is part of the question.
 */
final class Containers
{
    /** @return array<string, Setup> by package name, this one first */
    public static function all(): array
    {
        return [
            'tkotosz/container' => new Setup(
                'this one',
                '`new Container()`',
                'tkotosz',
                static fn (array $classes): ContainerInterface => new Container(),
            ),
            'php-di/php-di' => new Setup(
                'PHP-DI',
                '`new Container()`',
                'phpDi',
                static fn (array $classes): ContainerInterface => new PhpDi(),
            ),
            'league/container' => new Setup(
                'league',
                'with its `ReflectionContainer` added as a delegate, which is what turns on autowiring',
                'league',
                static function (array $classes): ContainerInterface {
                    $container = new League();
                    $container->delegate(new ReflectionContainer());

                    return $container;
                },
            ),
            'illuminate/container' => new Setup(
                'illuminate',
                '`new Container()`',
                'illuminate',
                static fn (array $classes): ContainerInterface => new Illuminate(),
            ),
            'symfony/dependency-injection' => new Setup(
                'Symfony',
                'each class registered with autowiring, then the container compiled',
                'symfony',
                static function (array $classes): ContainerInterface {
                    $container = new ContainerBuilder();
                    foreach ($classes as $class) {
                        $container->register($class, $class)->setAutowired(true)->setPublic(true);
                    }
                    $container->compile();

                    return $container;
                },
                compiled: true,
            ),
        ];
    }
}
