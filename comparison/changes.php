<?php

declare(strict_types=1);

// For the update workflow: what `composer update` changed, as the pull request's title and body,
// and whether it is routine, in GitHub's output format (`php changes.php >> "$GITHUB_OUTPUT"`).
//
// Routine: only the files the update writes changed, and in the README only the versions and the
// two counted rows (packages, lines). Then the pull request merges itself once CI passes. When a
// measured answer changed, the text around the table may need changing too: it waits for a review.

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

$changedFiles = array_filter(explode("\n", (string) shell_exec('git -C .. status --porcelain --untracked-files=all')));
$onlyWritten = array_diff(
    array_map(static fn (string $line): string => substr($line, 3), $changedFiles),
    ['README.md', 'comparison/composer.lock', 'comparison/RESULTS.md'],
) === [];
// the README's lines that change with any new release: the versions, and the two counted rows
$measured = static fn (string $readme): array => array_values(preg_grep(
    '~^(- \[[\w/-]+\]\(https://packagist\.org/|\| Other packages it installs|\| Lines of PHP in the package)~',
    explode("\n", $readme),
    PREG_GREP_INVERT,
) ?: []);
$routine = $onlyWritten
    && $measured((string) shell_exec('git show HEAD:README.md'))
        === $measured((string) file_get_contents(dirname(__DIR__) . '/README.md'));

$title = $compared === [] ? 'comparison: run again' : 'comparison: ' . implode(', ', $compared);
$body = implode("\n", [
    '`composer update` and `php run.php` in `comparison/` changed what the README\'s comparison says.',
    '',
    $lines === []
        ? 'No version changed: the answers did (a new PHP version, for example).'
        : "Versions:\n\n" . implode("\n", $lines),
    '',
    $routine
        ? 'Only versions and counts changed: this pull request merges itself once CI passes.'
        : 'A measured answer changed: review the table, and the text around it in the README.',
]);

echo "title=$title\n",
    'routine=' . ($routine ? 'true' : 'false') . "\n",
    "body<<COMPARISON_BODY\n$body\nCOMPARISON_BODY\n";
