<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use Psr\Container\ContainerInterface;

/**
 * Each container as it comes, given what it needs to build classes from their constructors and
 * nothing more. Symfony's is the one that needs each class registered (autowired) and compiled
 * first: it is given the classes a question asks for, and compiling is part of the question.
 */
final class Containers
{
    /** @return array<string, \Closure(list<class-string>): ContainerInterface> */
    public static function all(): array
    {
        return [
            'tkotosz/container' => static fn (array $classes): ContainerInterface => new \Tkotosz\Container\Container(),
            'php-di/php-di' => static fn (array $classes): ContainerInterface => new \DI\Container(),
            'league/container' => static function (array $classes): ContainerInterface {
                $container = new \League\Container\Container();
                $container->delegate(new \League\Container\ReflectionContainer());

                return $container;
            },
            'illuminate/container' => static fn (array $classes): ContainerInterface => new \Illuminate\Container\Container(),
            'symfony/dependency-injection' => static function (array $classes): ContainerInterface {
                $container = new \Symfony\Component\DependencyInjection\ContainerBuilder();
                foreach ($classes as $class) {
                    $container->register($class, $class)->setAutowired(true)->setPublic(true);
                }
                $container->compile();

                return $container;
            },
        ];
    }
}
