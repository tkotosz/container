# tkotosz/container

[![License](https://poser.pugx.org/tkotosz/container/license)](https://packagist.org/packages/tkotosz/container)
[![Latest Stable Version](https://poser.pugx.org/tkotosz/container/version)](https://packagist.org/packages/tkotosz/container)
[![CI](https://github.com/tkotosz/container/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/container/actions/workflows/ci.yml)

A small [PSR-11](https://www.php-fig.org/psr/psr-11/) dependency injection container.

- **Autowiring.** It creates objects by reading their constructors, so most classes need no
  configuration.
- **Shared services.** Each service is created once; every `get()` returns the same object.
- **Definitions for the rest.** What autowiring can't handle (an interface, or a class that needs
  a value such as a DSN) gets a definition: a class name, a factory closure or a ready-made
  object.
- **Typed for PHPStan.** `get(Mailer::class)` is a `Mailer`, with no extension.
- **Clear errors.** A failure shows the whole dependency chain, down to the parameter.

Its only dependency is `psr/container`.

```sh
composer require tkotosz/container
```

PHP 8.4 or later.

## Usage

```php
<?php

use Tkotosz\Container\Container;

interface Mailer
{
    public function send(string $to, string $text): void;
}

final class LogMailer implements Mailer
{
    public function send(string $to, string $text): void
    {
        echo "to $to: $text\n";
    }
}

final readonly class Database
{
    public function __construct(public string $dsn)
    {
    }
}

final readonly class SignUp
{
    public function __construct(private Database $database, private Mailer $mailer)
    {
    }

    public function __invoke(string $email): void
    {
        $this->mailer->send($email, 'Welcome! (saved to ' . $this->database->dsn . ')');
    }
}

$container = new Container([
    // an interface: tell the container which class to use
    Mailer::class => LogMailer::class,
    // needs a string: a factory closure, called once
    Database::class => static fn (): Database => new Database('sqlite::memory:'),
]);

$container->get(SignUp::class)('ada@example.com');
// to ada@example.com: Welcome! (saved to sqlite::memory:)
```

`SignUp` needs no definition. The container sees that its constructor wants a `Database` and a
`Mailer`, gets both, and creates it. Calling `get(SignUp::class)` again returns the same object.

## Autowiring

For each constructor parameter, the container goes down this list and uses the first that fits:

1. The type is a single class or interface the container can provide (`Mailer`, `?Mailer`): it
   passes that service.
2. The parameter has a default value: it uses the default (`string $greeting = 'Hello'`).
3. The parameter is nullable (`?Mailer $mailer`): it passes null.
4. The type is a class or interface the container can't provide: an error saying what is missing
   further down the chain.
5. Anything else (for example `string $dsn` with no default) is an error: give the class a
   definition.

Variadic parameters are left empty. Union and intersection types count as having no class.

A service that is still being created can't be passed to a parameter. In a circular dependency,
that parameter falls back to its default or to null; if it has neither, the cycle is an error.
The service created with that default or null is shared like any other, so it keeps it even after
the other service exists. Which side of the cycle gets the null depends on which one is asked for
first.

## Definitions

Pass definitions to the constructor, keyed by the id you will ask for (usually a class or
interface name):

| Definition | What `get()` returns |
| --- | --- |
| a class name (`Mailer::class => LogMailer::class`) | an alias: the `LogMailer` service, the same object under both ids |
| a closure (`fn (Container $c): Database => …`) | a factory: what the closure returns. It is called once, with the container |
| any other object (`Clock::class => $frozenClock`) | that object, as it is (for example a test double) |

Things to know:

- **An id doesn't have to be a class name**, and a factory can return any value, not only an
  object: `'database.dsn' => fn (): string => getenv('DATABASE_DSN') ?: 'sqlite::memory:'`.
- **A string is always an alias, never a value.** `'database.dsn' => 'sqlite::memory:'` means
  "the service called `sqlite::memory:`". Wrap a value in a closure.
- **Only a `Closure` is called.** An invokable object is returned as it is, like any other
  object. To use it as a factory, turn it into a closure: `Clock::class => $clockFactory(...)`.
- **The result must match the id.** When the id is a class or interface name, what the
  definition gives must be an instance of it; otherwise `get()` throws
  (`Cannot build Mailer: its definition gives Clock`).
- **The container provides itself.** A parameter typed `Container` or PSR-11's
  `ContainerInterface` gets the container. Those two ids can't have a definition: the
  constructor throws an `InvalidArgumentException`.

## get() and has()

- `get($id)` creates the service on the first call and returns the same one afterwards. It
  checks first and creates afterwards: when the service can't be created, it throws before
  creating anything. If a constructor or a factory throws, nothing is stored, so the next call
  tries again.
- `has($id)` tells whether `get($id)` would succeed, without creating anything. It follows
  aliases, checks that definitions match the id's type, and checks constructors all the way down
  the dependency chain:
  - when `has()` returns false, `get()` throws;
  - when `has()` returns true, `get()` succeeds unless a constructor or a factory closure throws.
    The container can't know what a closure returns before calling it, so a factory always counts
    as available.
- Inside a factory, both see what is being created: a service that would need the one the
  factory is creating is not available. A factory asking for an id with nothing behind it gets
  `NotFound`, so it can fall back to a default; only the outer `get()` turns it into a
  `CannotBuild`.

## Every service is shared

The container implements PSR-11 and nothing more: `get()` and `has()`. There is no "not shared"
definition and no method creating a new instance on each call.

Services are expected to be stateless. When you need a new object each time, for example a
class from another package that keeps state, write a small factory of your own and let the
container share the factory:

```php
interface PdfRenderers
{
    public function new(): PdfRenderer;
}

final readonly class NewPdfRenderers implements PdfRenderers
{
    public function __construct(private Fonts $fonts)
    {
    }

    public function new(): PdfRenderer
    {
        return new PdfRenderer($this->fonts);
    }
}

// definitions: PdfRenderers::class => NewPdfRenderers::class
```

A class that needs renderers takes `PdfRenderers` in its constructor and calls `new()` for each
job. That class never sees the container, and a test can give it a stub.

A method like `make()` on the container would save writing the factory, but every class using it
would depend on the whole container and could create anything from it. A "not shared" definition
would only give each class its own copy, injected once, so it still lives as long as the class
that holds it.

## Errors

Both exceptions implement PSR-11's interfaces:

- `NotFound` (`NotFoundExceptionInterface`): nothing is defined under the id, and the container
  can't autowire it: it is an interface, an abstract class, an enum, a class without a public
  constructor, or not a class at all.
- `CannotBuild` (`ContainerExceptionInterface`): the id exists, but creating it or one of its
  dependencies failed: a parameter with no value, a circular dependency, a definition giving the
  wrong type, a constructor or factory that threw (available from `getPrevious()`), or a missing
  dependency further down. PSR-11 requires that a missing *dependency* is not reported as "not
  found" for the service you asked for, which is why that case is a `CannotBuild` too.

The constructor throws PHP's `InvalidArgumentException` when a definition uses one of the
container's own ids (`Container`, `ContainerInterface`).

Every message shows the dependency chain that led to the problem:

```
Cannot build App\Reports → App\Database: its parameter $dsn (string) has no default value: give the class a definition
Cannot build App\Chicken → App\Egg → App\Chicken: it needs itself
Nothing for App\SignUp → App\Mailer: an interface needs a definition
```

## PHPStan

`get()` is typed with plain PHPDoc, so PHPStan needs no extension: `get(SignUp::class)` is a
`SignUp`, and any other id is `mixed`.

```php
/**
 * @template T of object
 * @param class-string<T>|string $id
 * @return ($id is class-string<T> ? T : mixed)
 */
public function get(string $id): mixed
```

## Why another container

It is meant for applications that create almost everything by autowiring, want every service
shared, and want no configuration. It also had to have a `get()` that PHPStan understands, a
`has()` that is accurate, errors that point to the exact parameter, and code small enough to read
in one sitting.

<!-- comparison: written by comparison/run.php, do not edit by hand -->

To compare, four well-known PSR-11 containers were given the same classes and asked the same
questions, at the versions in `comparison/composer.lock`:

- [php-di/php-di](https://packagist.org/packages/php-di/php-di) 7.1.1
- [league/container](https://packagist.org/packages/league/container) 5.2.0
- [illuminate/container](https://packagist.org/packages/illuminate/container) 13.46.0
- [symfony/dependency-injection](https://packagist.org/packages/symfony/dependency-injection) 8.2.1

Each was set up the default way:

- PHP-DI: `new Container()`;
- league: with its `ReflectionContainer` added as a delegate, which is what turns on autowiring;
- illuminate: `new Container()`;
- Symfony: each class registered with autowiring, then the container compiled.

| | this one | PHP-DI | league | illuminate | Symfony |
| --- | --- | --- | --- | --- | --- |
| Autowires a class with no configuration | yes | yes | yes | yes | only once registered and compiled |
| Returns the same object on every `get()` | yes | yes | no [^league-cache] | no [^singleton] | yes |
| `has()` for a class it can autowire | true | true | true | false [^has] | true |
| `has()` for a class it can't build (a dependency needs a `string` with no default) | false | true | true | false | compiling fails first |
| `get()` for that class | error naming `Reports`, `Database` and `$dsn` | error naming `Reports`, `Database` and `$dsn` | a `TypeError`: a `ResolvableArgument` given for a `string` | "not found" naming `Reports` (`Database` and `$dsn` only in the previous exception) | compile error naming `Database` and `$dsn` |
| A circular dependency (A needs B needs A) | error showing the cycle | error showing the cycle | PHP runs out of memory | PHP runs out of memory | compile error showing the cycle |
| A class needing an interface with no definition | error naming `Signup` and `Mailer` | error naming `Signup` and `Mailer` | a `TypeError`: a `ResolvableArgument` given for a `Mailer` | "not found" naming `Signup` (`Mailer` only in the previous exception) | compile error naming `Signup` and `Mailer` |
| A `?Mailer` parameter, no mailer available | passes null | error | a `TypeError`: a `ResolvableArgument` given for a `Mailer` | "not found" | passes null |
| PHPStan's type of `get(Greeter::class)`, no extension | `Greeter` | `mixed` | `mixed` | `Greeter` | `object` [^symfony-phpstan] |
| Compiled to PHP | no | optional [^php-di-compile] | no | no | yes [^symfony-compile] |
| Other packages it installs (besides `psr/container`) | 0 | 2 | 1 | 9 | 4 |
| Lines of PHP in the package | ~490 | ~5,500 | ~2,300 | ~2,800 | ~28,800 |

[^league-cache]: Shared once its `ReflectionContainer` is created with `cacheResolutions: true`
    ([league/container: auto wiring](https://container.thephpleague.com/5.x/auto-wiring/)).
[^singleton]: Shared once bound with `singleton()`
    ([Laravel: service container](https://laravel.com/docs/13.x/container)).
[^has]: `has()` is true only for what was bound; `get()` still autowires the class.
[^symfony-phpstan]: [phpstan/phpstan-symfony](https://github.com/phpstan/phpstan-symfony) types
    it from the compiled container.
[^php-di-compile]: [PHP-DI: performances](https://php-di.org/doc/performances.html).
[^symfony-compile]: [Symfony: compiling the container](https://symfony.com/doc/current/components/dependency_injection/compilation.html).

<!-- comparison: end -->

The scripts and their full output (every message each container produced) are in
[`comparison/`](https://github.com/tkotosz/container/tree/main/comparison): run
`composer install` there, then `php run.php`, which writes them and the comparison above. CI
runs `php run.php --check`, which fails when the comparison above is not what the containers do.
Every day, a workflow asks the containers again at their latest releases and opens a pull request
when the answers change.

### When to use another container

This one does only what is described above. Pick another one when you need:

- **Performance at scale.** This container uses reflection, and walks the constructor chain on
  every `has()` and before creating a service in `get()`. Symfony, and PHP-DI in compiled mode,
  do this work ahead of time.
- **A new object on each `get()`, or lazy services.** Here every service is shared and created
  on first use (see [Every service is shared](#every-service-is-shared) for the factory to
  write instead).
- **Config values injected by parameter name, tags, decorators, contextual binding, setter or
  property injection, or attributes such as `#[Inject]`.** None of these exist here; a factory
  closure covers the occasional case.
- **Catching mistakes before the application runs.** Symfony finds the problems above when it
  compiles. Here they show up on the first `get()`, so write a test that calls `get()` for each
  top-level service.

## Development

```sh
composer install
vendor/bin/phpunit                 # the tests, and the README's examples
vendor/bin/phpstan analyse         # level max
vendor/bin/phpcs                   # code style (PSR-12, classes imported with use); vendor/bin/phpcbf fixes it
```

## License

MIT
