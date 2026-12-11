<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use RecursiveArrayIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/** What composer.lock and the installed files say about the packages compared. */
final readonly class Packages
{
    /**
     * @param array<string, string> $versions by package, as locked
     * @param array<string, list<string>> $requires by package: what it requires, as locked
     * @param array<string, list<string>> $autoloaded by package: the files and folders Composer autoloads from it
     */
    private function __construct(private array $versions, private array $requires, private array $autoloaded)
    {
    }

    public static function read(string $dir): self
    {
        $versions = $requires = $autoloaded = [];
        $lock = (string) file_get_contents("$dir/composer.lock");
        $versions = self::lockedVersions($lock);
        foreach (self::packages($lock) as $name => $package) {
            $requires[$name] = array_map(
                strval(...),
                array_keys(is_array($package['require'] ?? null) ? $package['require'] : []),
            );
        }
        $installed = (string) file_get_contents("$dir/vendor/composer/installed.json");
        foreach (self::packages($installed) as $name => $package) {
            $root = "$dir/vendor/composer/"
                . (is_string($package['install-path'] ?? null) ? $package['install-path'] : '');
            $autoload = is_array($package['autoload'] ?? null) ? $package['autoload'] : [];
            unset($autoload['exclude-from-classmap']);
            $autoloaded[$name] = [];
            foreach (new RecursiveIteratorIterator(new RecursiveArrayIterator($autoload)) as $path) {
                if (is_string($path)) {
                    $autoloaded[$name][] = "$root/$path";
                }
            }
        }

        return new self($versions, $requires, $autoloaded);
    }

    public function version(string $name): string
    {
        return $this->versions[$name] ?? '?';
    }

    /** How many other packages installing it brings, besides `psr/container`. */
    public function others(string $name): int
    {
        $found = [];
        $next = [$name];
        while ($next !== []) {
            foreach ($this->requires[array_pop($next)] ?? [] as $required) {
                if ($required !== 'psr/container' && isset($this->versions[$required]) && !isset($found[$required])) {
                    $found[$required] = true;
                    $next[] = $required;
                }
            }
        }

        return count($found);
    }

    /** Lines of PHP in what Composer autoloads from it, its tests left out. */
    public function lines(string $name): int
    {
        $files = [];
        foreach ($this->autoloaded[$name] ?? [] as $path) {
            $found = is_dir($path)
                ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path))
                : [new SplFileInfo($path)];
            foreach ($found as $file) {
                if (
                    $file instanceof SplFileInfo
                    && $file->getExtension() === 'php'
                    && preg_match('~/tests?/~i', $file->getPathname()) !== 1
                ) {
                    $files[(string) $file->getRealPath()] = true;
                }
            }
        }

        return array_sum(array_map(static fn (string $file): int => count(file($file) ?: []), array_keys($files)));
    }

    /** @return array<string, string> the versions in a composer.lock, by package */
    public static function lockedVersions(string $lock): array
    {
        return array_map(
            static fn (array $package): string => ltrim(
                is_string($package['version'] ?? null) ? $package['version'] : '',
                'v',
            ),
            self::packages($lock),
        );
    }

    /**
     * @return array<string, array<mixed>> the packages listed in Composer's JSON (a lock file or installed.json),
     *     by name
     */
    private static function packages(string $json): array
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $byName = [];
        foreach (is_array($data) && is_array($data['packages'] ?? null) ? $data['packages'] : [] as $package) {
            if (is_array($package) && is_string($package['name'] ?? null)) {
                $byName[$package['name']] = $package;
            }
        }

        return $byName;
    }
}
