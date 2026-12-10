<?php

declare(strict_types=1);

// For the update workflow: what `composer update` changed in composer.lock, as the pull request's
// title and body, in GitHub's output format (`php changes.php >> "$GITHUB_OUTPUT"`).

use Tkotosz\Container\Comparison\Containers;
use Tkotosz\Container\Comparison\Packages;

require __DIR__ . '/vendor/autoload.php';

$before = Packages::lockedVersions((string) shell_exec('git show HEAD:./composer.lock'));
$after = Packages::lockedVersions((string) file_get_contents(__DIR__ . '/composer.lock'));

$lines = [];
$compared = [];
foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $package) {
    $old = $before[$package] ?? null;
    $new = $after[$package] ?? null;
    if ($old === $new) {
        continue;
    }
    $lines[] = sprintf('- `%s`: %s → %s', $package, $old ?? 'not installed', $new ?? 'removed');
    if ($new !== null && (isset(Containers::all()[$package]) || $package === 'phpstan/phpstan')) {
        $compared[] = "$package $new";
    }
}
sort($lines);

$title = $compared === [] ? 'comparison: run again' : 'comparison: ' . implode(', ', $compared);
$body = implode("\n", [
    '`composer update` and `php run.php` in `comparison/` changed what the README\'s comparison says.',
    '',
    $lines === [] ? 'No version changed: the answers did (a new PHP version, for example).' : "Versions:\n\n" . implode("\n", $lines),
    '',
    'Review the README\'s table in the diff. CI on this pull request waits for "Approve and run": a workflow opened it.',
]);

echo "title=$title\n", "body<<COMPARISON_BODY\n$body\nCOMPARISON_BODY\n";
