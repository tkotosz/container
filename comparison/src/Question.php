<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use Closure;
use Psr\Container\ContainerInterface;

final readonly class Question
{
    /**
     * @param string $label as RESULTS.md shows it
     * @param list<class-string> $classes the classes it asks for: what Symfony registers
     * @param Closure(ContainerInterface): string $ask the answer, when the container doesn't throw
     */
    public function __construct(public string $label, public array $classes, private Closure $ask)
    {
    }

    public function ask(ContainerInterface $container): string
    {
        return ($this->ask)($container);
    }
}
