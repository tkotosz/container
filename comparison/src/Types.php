<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

/** What PHPStan, with no extension, says each call in types.php gives. */
final class Types
{
    /** @return array<string, array{container: string, call: string, type: string}> by function name */
    public static function read(string $dir): array
    {
        exec(
            sprintf('%s/vendor/bin/phpstan analyse -c %s/types.neon --no-progress --error-format=raw 2>&1', $dir, $dir),
            $output,
        );
        $lines = file("$dir/types.php") ?: [];
        $types = [];
        foreach ($output as $line) {
            // the line may end with ` [identifier=…]`: PHPStan adds it in some environments
            if (
                preg_match('/types\.php:(\d+):Dumped type: (.+?)(?: \[identifier=[^\]]+\])?$/', $line, $dumped) === 1
                && preg_match(
                    '/^function (\w+)\((.+?) \$c\): void \{ PHPStan\\\\dumpType\((.+?)\); \}/',
                    $lines[(int) $dumped[1] - 1] ?? '',
                    $function,
                ) === 1
            ) {
                $types[$function[1]] = ['container' => $function[2], 'call' => $function[3], 'type' => $dumped[2]];
            }
        }

        return $types;
    }
}
