<?php

declare(strict_types=1);

// The same questions asked of each container: `php run.php` prints what each one does.

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Tkotosz\Container\Comparison\Containers;
use Tkotosz\Container\Tests\Fixtures\Chicken;
use Tkotosz\Container\Tests\Fixtures\Clock;
use Tkotosz\Container\Tests\Fixtures\Database;
use Tkotosz\Container\Tests\Fixtures\Egg;
use Tkotosz\Container\Tests\Fixtures\Greeter;
use Tkotosz\Container\Tests\Fixtures\Mailer;
use Tkotosz\Container\Tests\Fixtures\Quiet;
use Tkotosz\Container\Tests\Fixtures\Reports;
use Tkotosz\Container\Tests\Fixtures\Signup;

require __DIR__ . '/vendor/autoload.php';

/** What happened: the answer, or the error thrown (its class, PSR-11 kind and message). */
function attempt(Closure $question): string
{
    try {
        return $question();
    } catch (Throwable $e) {
        $kind = $e instanceof NotFoundExceptionInterface ? 'not found' : ($e instanceof ContainerExceptionInterface ? 'container error' : 'other error');
        $message = preg_replace('/\s+/', ' ', $e->getMessage() . ($e->getPrevious() !== null && $e->getPrevious()->getMessage() !== $e->getMessage() ? ' — caused by: ' . $e->getPrevious()->getMessage() : ''));

        return sprintf('%s (%s, %s): %s', $kind, new ReflectionClass($e)->getShortName(), $e::class, mb_strimwidth((string) $message, 0, 400, '…'));
    }
}

$questions = [
    'builds a class from its constructor, with no configuration' => [[Greeter::class, Clock::class], static function (ContainerInterface $c): string {
        $greeter = $c->get(Greeter::class);
        assert($greeter instanceof Greeter);

        return sprintf('yes (%s, "%s")', $greeter->clock::class, $greeter->greeting);
    }],
    'gives the same object each time' => [[Greeter::class, Clock::class], static fn (ContainerInterface $c): string => $c->get(Greeter::class) === $c->get(Greeter::class) ? 'yes' : 'no: a new one each time'],
    'has() for a class it can build, with no configuration' => [[Greeter::class, Clock::class], static fn (ContainerInterface $c): string => $c->has(Greeter::class) ? 'true' : 'false'],
    'has() for a class it cannot build (a `string` with no default, further down)' => [[Reports::class, Database::class], static fn (ContainerInterface $c): string => $c->has(Reports::class) ? 'true' : 'false'],
    'get() for that class' => [[Reports::class, Database::class], static fn (ContainerInterface $c): string => 'built: ' . get_debug_type($c->get(Reports::class))],
    'a cycle' => [[Chicken::class, Egg::class], static fn (ContainerInterface $c): string => 'built: ' . get_debug_type($c->get(Chicken::class))],
    'an interface with no definition' => [[], static fn (ContainerInterface $c): string => 'built: ' . get_debug_type($c->get(Mailer::class))],
    'a class needing that interface' => [[Signup::class, Clock::class], static fn (ContainerInterface $c): string => 'built: ' . get_debug_type($c->get(Signup::class))],
    'a parameter taking null, nothing for it (?Mailer)' => [[Quiet::class], static function (ContainerInterface $c): string {
        $quiet = $c->get(Quiet::class);
        assert($quiet instanceof Quiet);

        return 'built, mailer: ' . get_debug_type($quiet->mailer);
    }],
];

// Each question in a process of its own: a container that crashes PHP (a cycle followed until
// memory runs out) is an answer too.
if (isset($argv[2])) {
    [$classes, $ask] = array_values($questions)[(int) $argv[2]];
    echo attempt(static fn (): string => $ask(Containers::all()[$argv[1]]($classes)));
    exit(0);
}
echo "# What each container does\n\nPHP " . PHP_VERSION . ', ' . date('Y-m-d') . ". Written by `php run.php`.\n\n";
foreach (array_keys(Containers::all()) as $name) {
    echo "## $name " . Composer\InstalledVersions::getPrettyVersion($name) . "\n\n";
    foreach (array_keys($questions) as $i => $question) {
        $output = [];
        exec(sprintf('%s -d memory_limit=128M %s %s %d 2>&1', PHP_BINARY, escapeshellarg(__FILE__), escapeshellarg($name), $i), $output, $status);
        $output = str_replace(__DIR__ . '/', '', implode(' ', $output)); // paths from here, not from the machine's root
        $answer = $status === 0 ? $output : 'PHP crashed: ' . mb_strimwidth(preg_replace('/\s+/', ' ', $output) ?? '', 0, 200, '…');
        echo "- $question: $answer\n";
    }
    echo "\n";
}

// What PHPStan reads from each get(), with no extension: types.php, analysed.
echo "## PHPStan " . Composer\InstalledVersions::getPrettyVersion('phpstan/phpstan') . ", what get(Greeter::class) is\n\n";
exec(sprintf('%s/vendor/bin/phpstan analyse -c %s/types.neon --no-progress --error-format=raw 2>&1', __DIR__, __DIR__), $output);
$lines = file(__DIR__ . '/types.php') ?: [];
foreach ($output as $line) {
    if (preg_match('/types\.php:(\d+):Dumped type: (.+) \[identifier/', $line, $m) === 1 && preg_match('/^function (\w+)\((.+?) \$c\): void \{ PHPStan\\\\dumpType\((.+?)\); \}/', $lines[(int) $m[1] - 1] ?? '', $f) === 1) {
        echo "- `$f[2]`, `$f[3]`: `$m[2]`\n";
    }
}
