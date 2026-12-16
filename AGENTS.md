# tkotosz/container

A small PSR-11 container (`src/`, namespace `Tkotosz\Container\`): autowiring by constructor, a few
definitions, each entry once, `get()` typed for PHPStan, errors naming the chain. At run time it
needs `psr/container` only. It follows the package skeleton
(`php-packages-project/php-package-skeleton`).

- Install: `composer install` (`composer.lock` is not committed: CI resolves the dependencies
  fresh, highest and lowest).
- Tests: `vendor/bin/phpunit`: the container, the types PHPStan works out for `get()`
  (`tests/types/`), and the README's example (`tests/ReadmeTest.php`).
- Static analysis: `vendor/bin/phpstan analyse` (level max, `src/` and `tests/`; with the
  deprecation rules, the PHPUnit extension, the strict rules with `?:` allowed, and
  thecodingmachine/safe's rule: the tests call PHP's functions as their `Safe\` versions).
- Code style: `vendor/bin/phpcs` (PSR-12, and classes imported with `use`, root-namespace ones too),
  `vendor/bin/phpcbf` fixes what it reports; long lines are wrapped by hand.
- Mutation testing: `infection` (CI: PHP 8.4 with pcov); at least the share of covered mutants set
  in `infection.json5` must be caught. In CI a pull request mutates only the lines it changes
  (`--git-diff-lines --git-diff-base=origin/main --ignore-msi-with-no-mutations`, the same locally
  on a branch); a push to `main` and the weekly run mutate all of `src/`, and an escaped mutant
  found there is fixed in a pull request of its own.
- `comparison/`: the README's comparison with the well-known containers, a project of its own
  (its own `composer.json`), measured by its scripts; a daily workflow
  (`comparison-update.yml`) updates it to the latest releases.
- CI (`.github/workflows/ci.yml`): its job names are the required checks of the "CI must pass"
  ruleset; renaming a job or changing the matrix means updating the ruleset. Dependabot watches
  the GitHub Actions and, weekly, new major versions of the dependencies.
