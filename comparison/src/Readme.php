<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use RuntimeException;

/**
 * The comparison in the README, written from the answers: which versions, how each container
 * was set up, and the table. Only what can't be measured is written here by hand: whether a
 * container compiles to PHP, and the footnotes.
 */
final class Readme
{
    private const string START = '<!-- comparison: written by comparison/run.php, do not edit by hand -->';
    private const string END = '<!-- comparison: end -->';

    /** From each container's documentation, see the footnotes. */
    private const array COMPILED = [
        'tkotosz/container' => 'no',
        'php-di/php-di' => 'optional',
        'league/container' => 'no',
        'illuminate/container' => 'no',
        'symfony/dependency-injection' => 'yes',
    ];

    /** @var array<string, array<string, string>> footnotes by row, then package */
    private const array NOTES = [
        'shared' => ['league/container' => 'league-cache', 'illuminate/container' => 'singleton'],
        'has' => ['illuminate/container' => 'has'],
        'types' => ['symfony/dependency-injection' => 'symfony-phpstan'],
        'compiled' => ['php-di/php-di' => 'php-di-compile', 'symfony/dependency-injection' => 'symfony-compile'],
    ];

    private const string FOOTNOTES = <<<'MD'
        [^league-cache]: Shared once its `ReflectionContainer` is created with `cacheResolutions: true`
            ([league/container: auto wiring](https://container.thephpleague.com/5.x/auto-wiring/)).
        [^singleton]: Shared once bound with `singleton()`
            ([Laravel: service container](https://laravel.com/docs/13.x/container)).
        [^has]: `has()` is true only for what was bound; `get()` still autowires the class.
        [^symfony-phpstan]: [phpstan/phpstan-symfony](https://github.com/phpstan/phpstan-symfony) types
            it from the compiled container.
        [^php-di-compile]: [PHP-DI: performances](https://php-di.org/doc/performances.html).
        MD
        . "\n[^symfony-compile]: [Symfony: compiling the container]"
        . '(https://symfony.com/doc/current/components/dependency_injection/compilation.html).';

    /**
     * @param array<string, array<string, Answer>> $answers by package, then question
     * @param array<string, array{container: string, call: string, type: string}> $types by function in types.php
     */
    public static function section(array $answers, array $types, Packages $packages): string
    {
        $setups = Containers::all();
        $others = array_slice($setups, 1, preserve_keys: true);

        $lines = ['To compare, four well-known PSR-11 containers were given the same classes and asked the same'];
        $lines[] = 'questions, at the versions in `comparison/composer.lock`:';
        $lines[] = '';
        foreach (array_keys($others) as $package) {
            $lines[] = sprintf(
                '- [%1$s](https://packagist.org/packages/%1$s) %2$s',
                $package,
                $packages->version($package),
            );
        }
        $lines[] = '';
        $lines[] = 'Each was set up the default way:';
        $lines[] = '';
        foreach (array_values($others) as $i => $setup) {
            $lines[] = sprintf('- %s: %s%s', $setup->label, $setup->description, $i === count($others) - 1 ? '.' : ';');
        }
        $lines[] = '';

        $rows = [
            'Autowires a class with no configuration' =>
                static fn (string $p, Setup $s): string => self::autowires($answers[$p]['autowires'], $s),
            'Returns the same object on every `get()`' =>
                static fn (string $p, Setup $s): string => self::described($answers[$p]['shared'], $s)
                    . self::note('shared', $p),
            '`has()` for a class it can autowire' =>
                static fn (string $p, Setup $s): string => self::described($answers[$p]['has'], $s)
                    . self::note('has', $p),
            "`has()` for a class it can't build (a dependency needs a `string` with no default)" =>
                static fn (string $p, Setup $s): string => self::orCompilingFails($answers[$p]['has-unbuildable'], $s),
            '`get()` for that class' =>
                static fn (string $p, Setup $s): string => self::described(
                    $answers[$p]['get-unbuildable'],
                    $s,
                    ['Reports', 'Database', '$dsn'],
                ),
            'A circular dependency (A needs B needs A)' =>
                static fn (string $p, Setup $s): string => self::described(
                    $answers[$p]['cycle'],
                    $s,
                    ['Chicken', 'Egg'],
                    cycle: true,
                ),
            'A class needing an interface with no definition' =>
                static fn (string $p, Setup $s): string => self::described(
                    $answers[$p]['needs-interface'],
                    $s,
                    ['Signup', 'Mailer'],
                ),
            'A `?Mailer` parameter, no mailer available' =>
                static fn (string $p, Setup $s): string => self::described($answers[$p]['nullable'], $s),
            "PHPStan's type of `get(Greeter::class)`, no extension" =>
                static fn (string $p, Setup $s): string => '`'
                    . self::short($types[$s->typesFunction]['type'] ?? '?')
                    . '`'
                    . self::note('types', $p),
            'Compiled to PHP' =>
                static fn (string $p, Setup $s): string => self::COMPILED[$p] . self::note('compiled', $p),
            'Other packages it installs (besides `psr/container`)' =>
                static fn (string $p, Setup $s): string => (string) $packages->others($p),
            'Lines of PHP in the package' =>
                static fn (string $p, Setup $s): string => self::about($packages->lines($p)),
        ];
        $lines[] = '| | '
            . implode(' | ', array_map(static fn (Setup $setup): string => $setup->label, $setups))
            . ' |';
        $lines[] = '|' . str_repeat(' --- |', count($setups) + 1);
        foreach ($rows as $label => $cell) {
            $cells = array_map(
                static fn (string $package): string => $cell($package, $setups[$package]),
                array_keys($setups),
            );
            $lines[] = "| $label | " . implode(' | ', $cells) . ' |';
        }

        return implode("\n", $lines) . "\n\n" . self::FOOTNOTES . "\n";
    }

    /** The README with its comparison replaced by the one given. */
    public static function replaceSection(string $readme, string $section): string
    {
        $start = strpos($readme, self::START);
        $end = strpos($readme, self::END);
        if ($start === false || $end === false || $end < $start) {
            throw new RuntimeException('README.md has no comparison markers: ' . self::START . ' … ' . self::END);
        }
        $from = $start + strlen(self::START);

        return substr($readme, 0, $from) . "\n\n" . $section . "\n" . substr($readme, $end);
    }

    private static function autowires(Answer $answer, Setup $setup): string
    {
        if ($answer->outcome === 'value' && $answer->text === 'yes' && $setup->compiled) {
            return 'only once registered and compiled';
        }

        return self::described($answer, $setup);
    }

    /** A container that compiles finds the problem while compiling: the question is never asked. */
    private static function orCompilingFails(Answer $answer, Setup $setup): string
    {
        if ($answer->outcome === 'error' && $answer->phase === 'setup' && $setup->compiled) {
            return 'compiling fails first';
        }

        return self::described($answer, $setup);
    }

    /**
     * The answer, or the exception in a few words: its kind, and which of the names its message
     * mentions (the ones that let you find the problem).
     *
     * @param list<string> $names
     */
    private static function described(Answer $answer, Setup $setup, array $names = [], bool $cycle = false): string
    {
        if ($answer->outcome === 'value') {
            return $answer->text;
        }
        if ($answer->outcome === 'crash') {
            return str_contains($answer->text, 'Allowed memory size') ? 'PHP runs out of memory' : 'PHP crashes';
        }
        if (
            $answer->class === 'TypeError'
            && preg_match('/must be of type \??([\w\\\\]+), ([\w\\\\]+) given/', $answer->text, $types) === 1
        ) {
            return sprintf('a `TypeError`: a `%s` given for a `%s`', self::short($types[2]), self::short($types[1]));
        }
        $kind = match (true) {
            $answer->phase === 'setup' => $setup->compiled ? 'compile error' : 'error while setting up',
            $answer->notFound => '"not found"',
            default => 'error',
        };
        if ($cycle && preg_match_all('/(?<![\w$])' . preg_quote($names[0], '/') . '(?!\w)/', $answer->text) >= 2) {
            return "$kind showing the cycle";
        }
        $named = array_values(array_filter(
            $names,
            static fn (string $name): bool => self::mentions($answer->text, $name),
        ));
        $before = array_values(array_filter(
            $names,
            static fn (string $name): bool => !in_array($name, $named, true)
                && self::mentions($answer->previous, $name),
        ));

        return $kind
            . ($named === [] ? '' : ' naming ' . self::listed($named))
            . ($before === [] ? '' : ' (' . self::listed($before) . ' only in the previous exception)');
    }

    private static function mentions(string $text, string $name): bool
    {
        return preg_match('/(?<![\w$])' . preg_quote($name, '/') . '(?!\w)/', $text) === 1;
    }

    /** @param non-empty-list<string> $names */
    private static function listed(array $names): string
    {
        $quoted = array_map(static fn (string $name): string => "`$name`", $names);
        $last = array_pop($quoted);

        return $quoted === [] ? $last : implode(', ', $quoted) . " and $last";
    }

    private static function note(string $row, string $package): string
    {
        $note = self::NOTES[$row][$package] ?? null;

        return $note === null ? '' : " [^$note]";
    }

    private static function short(string $class): string
    {
        $parts = explode('\\', $class);

        return end($parts);
    }

    private static function about(int $lines): string
    {
        return '~' . number_format($lines < 1000 ? (int) round($lines, -1) : (int) round($lines, -2));
    }
}
