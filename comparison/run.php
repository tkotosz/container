<?php

declare(strict_types=1);

// Asks each container the same questions. `php run.php` writes every answer to RESULTS.md and the
// comparison in ../README.md (between its markers). `php run.php --check` only checks that the
// README's comparison is what the containers do now, and fails when it is not.

use Tkotosz\Container\Comparison\Answer;
use Tkotosz\Container\Comparison\Containers;
use Tkotosz\Container\Comparison\Packages;
use Tkotosz\Container\Comparison\Questions;
use Tkotosz\Container\Comparison\Readme;
use Tkotosz\Container\Comparison\Types;

require __DIR__ . '/vendor/autoload.php';

// One question to one container, in a process of its own: a container that crashes PHP (a cycle
// followed until memory runs out) gives an answer too.
if (($argv[1] ?? '') === 'ask') {
    echo "\n", Answer::ask(Containers::all()[$argv[2]], Questions::all()[$argv[3]])->printed();
    exit(0);
}

$answers = [];
foreach (array_keys(Containers::all()) as $package) {
    foreach (array_keys(Questions::all()) as $question) {
        $output = [];
        exec(sprintf(
            '%s -d memory_limit=128M %s ask %s %s 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg(__FILE__),
            escapeshellarg($package),
            escapeshellarg($question),
        ), $output, $status);
        // the answer is the last line; paths from here, not from the machine's root
        $printed = $status === 0 ? (string) end($output) : str_replace(__DIR__ . '/', '', implode(' ', $output));
        $answers[$package][$question] = Answer::fromProcess($status, $printed);
    }
}
$types = Types::read(__DIR__);
$packages = Packages::read(__DIR__);

$readmeFile = dirname(__DIR__) . '/README.md';
$readme = (string) file_get_contents($readmeFile);
$written = Readme::replaceSection($readme, Readme::section($answers, $types, $packages));

if (in_array('--check', $argv ?? [], true)) {
    if ($written !== $readme) {
        fwrite(
            STDERR,
            "README.md's comparison is not what the containers do now. Run `php run.php` and review the diff.\n",
        );
        exit(1);
    }
    echo "README.md's comparison is what the containers do now.\n";
    exit(0);
}
file_put_contents($readmeFile, $written);

$results = "# What each container does\n\nPHP " . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION
    . ". Written by `php run.php`.\n\n";
foreach ($answers as $package => $byQuestion) {
    $results .= "## $package " . $packages->version($package) . "\n\n";
    foreach ($byQuestion as $question => $answer) {
        $results .= '- ' . Questions::all()[$question]->label . ': ' . $answer->describe() . "\n";
    }
    $results .= "\n";
}
$results .= '## PHPStan ' . $packages->version('phpstan/phpstan') . ", what `get(Greeter::class)` is\n\n";
foreach ($types as $type) {
    $results .= "- `{$type['container']}`, `{$type['call']}`: `{$type['type']}`\n";
}
file_put_contents(__DIR__ . '/RESULTS.md', $results);
echo "Wrote RESULTS.md and the comparison in README.md.\n";
