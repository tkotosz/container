<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use Closure;
use Psr\Container\ContainerInterface;

/** How one container is set up for the questions. */
final readonly class Setup
{
    /**
     * @param string $label its column in the README's table
     * @param string $description how it is set up, for the README
     * @param string $typesFunction the function in types.php reading its `get()`
     * @param Closure(list<class-string>): ContainerInterface $create given the classes a question asks for
     * @param bool $compiled whether setting it up compiles it: its errors then come before any question
     */
    public function __construct(
        public string $label,
        public string $description,
        public string $typesFunction,
        private Closure $create,
        public bool $compiled = false,
    ) {
    }

    /** @param list<class-string> $classes */
    public function create(array $classes): ContainerInterface
    {
        return ($this->create)($classes);
    }
}
