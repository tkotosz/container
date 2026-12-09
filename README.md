# tkotosz/container

A small [PSR-11](https://www.php-fig.org/psr/psr-11/) container. It builds a class from its
constructor with no configuration, builds each entry once, takes a few definitions for what it
cannot build, types `get()` for PHPStan, and names the chain of entries when something cannot be
built. About 230 lines, and nothing but `psr/container` beside it.

```sh
composer require tkotosz/container
```

PHP 8.4 or later.

## Use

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
    // an interface: the class to build
    Mailer::class => LogMailer::class,
    // a closure: called once, its result the entry
    Database::class => static fn (): Database => new Database('sqlite::memory:'),
]);

$container->get(SignUp::class)('ada@example.com');
// to ada@example.com: Welcome! (saved to sqlite::memory:)
```

`SignUp` has no definition: the container reads its constructor, gets a `Database` and a `Mailer`
from itself, and builds it. The next `get(SignUp::class)` gives the same object.

## Building a class from its constructor

For each constructor parameter, in order:

1. typed with one class or interface the container can give (`Mailer`, `?Mailer`): that entry;
2. otherwise, with a default value: the default (`string $greeting = 'Hello'`);
3. otherwise, taking null (`?Mailer $mailer`): null;
4. otherwise, typed with a class or interface: `get()` of it, so the error names what is missing
   further down;
5. otherwise (`string $dsn`, no default): an error; give the class a definition.

A variadic parameter is left empty. A union or intersection type counts as no class. An entry
that is already being built is not one the container can give: a parameter that would need it
again gets its default or null, and otherwise the cycle is an error.

## Definitions

The constructor takes definitions by the name asked for, usually a class or an interface:

| Definition | The entry |
| --- | --- |
| a class name (`Mailer::class => LogMailer::class`) | that class's entry: one object under both names |
| a closure (`fn (Container $c): Database => …`) | what the closure returns, called once with the container |
| any other object (`Clock::class => $frozenClock`) | that object, as it is (a test replacing a part) |

A name that is not a class can have a definition too, and a closure may return any value:
`'database.dsn' => fn (): string => getenv('DATABASE_DSN') ?: 'sqlite::memory:'`. A string
definition is always the name of another entry, never a value: `'database.dsn' =>
'sqlite::memory:'` asks for an entry called `sqlite::memory:`.

Only a `Closure` is called. An invokable object is an entry like any other object; make it a
closure to have it called: `Clock::class => $clockFactory(...)`.

An entry asked for by a class or interface name must be an instance of it: a definition giving
something else is an error (`Cannot build Mailer: its definition gives Clock`).

The container is an entry itself: a parameter typed `Container` or PSR-11's `ContainerInterface`
gets the container, unless a definition gives that name something else.

## has() and get()

- `get($id)` builds the entry the first time and keeps it. If building fails, nothing is kept, so
  the next `get()` tries again.
- `has($id)` answers whether `get($id)` gives an entry, without building anything: it is true
  for an entry already built, a definition that gives one (followed down to what it names, and
  checked against the class or interface asked for), or a class whose constructor gets what it
  needs (checked down the chain). So when `has()` says false, `get()` throws; when it says true,
  `get()` gives the entry unless a constructor or a closure fails while building it. What a
  closure returns is known only once it runs, so a closure definition counts as giving an entry.

## Errors

Both are PSR-11's:

- `NotFound` (`NotFoundExceptionInterface`): nothing for the name asked for. It has no definition
  and is not a class the container can build: an interface, an abstract class, a class with no
  public constructor, or no class at all.
- `CannotBuild` (`ContainerExceptionInterface`): the entry exists, but it or something it needs
  could not be built. This covers a parameter given nothing, a cycle, a definition giving
  something other than the class asked for, a constructor or closure that threw (kept as the
  previous exception), or something missing further down. PSR-11 asks that a missing dependency
  not come out as "not found" for the entry asked for.

Every message names the chain of entries that led to it:

```
Cannot build App\Reports → App\Database: its parameter $dsn (string) has no default value: give the class a definition
Cannot build App\Chicken → App\Egg → App\Chicken: it needs itself
Nothing for App\SignUp → App\Mailer: an interface needs a definition
```

## Types

`get()` is typed for PHPStan with no extension: `get(SignUp::class)` is a `SignUp`, and any
other name is `mixed`.

```php
/**
 * @template T of object
 * @param class-string<T>|string $id
 * @return ($id is class-string<T> ? T : mixed)
 */
public function get(string $id): mixed
```

## Why another container

It was written for applications that build almost everything from constructors and want each
entry once, with no configuration. It also had to have a `get()` that PHPStan reads, a `has()`
that tells the truth, and a mistake named down to the parameter, all while staying small enough
to read in one sitting. Four well-known PSR-11 containers were given the same classes and asked
the same questions. The versions were the latest on Packagist when measured, in December 2026:

- [php-di/php-di](https://packagist.org/packages/php-di/php-di) 7.1.1
- [league/container](https://packagist.org/packages/league/container) 5.2.0
- [illuminate/container](https://packagist.org/packages/illuminate/container) 13.46.0
- [symfony/dependency-injection](https://packagist.org/packages/symfony/dependency-injection) 8.2.0

Each was used as it comes:

- PHP-DI and illuminate: `new Container()`;
- league: its `ReflectionContainer` delegated;
- Symfony: each class registered as autowired, then compiled.

| | this one | PHP-DI | league | illuminate | Symfony |
| --- | --- | --- | --- | --- | --- |
| Builds a class from its constructor, nothing configured | yes | yes | yes | yes | once registered and compiled |
| Same object on each `get()` | yes | yes | no [^league-cache] | no [^singleton] | yes |
| `has()` for a class it can build, nothing configured | true | true | true | false [^has] | true |
| `has()` for a class it cannot build (a `string` with no default, one level down) | false | true | true | false | compiling fails first |
| `get()` of that class | names both classes and `$dsn` | names both classes and `$dsn` | a `TypeError`: an internal object passed as the `string` | "not found", naming the class only (`$dsn` in the previous exception) | compiling fails, naming the class and `$dsn` |
| A cycle (A needs B needs A) | error naming the cycle | error naming the cycle | PHP runs out of memory | PHP runs out of memory | error naming the cycle |
| A class needing an interface with no definition | error naming both | error naming both | a `TypeError` | "not found" for the class asked for | compiling fails, naming both |
| `?Mailer` parameter, no mailer | null | error | a `TypeError` | error | null |
| PHPStan's type of `get(Greeter::class)`, no extension | `Greeter` | `mixed` | `mixed` | `Greeter` | `object` [^symfony-phpstan] |
| Compiled to PHP | no | optional [^php-di-compile] | no | no | yes [^symfony-compile] |
| Other packages it installs (besides `psr/container`) | 0 | 2 | 1 | 9 | 4 |
| Lines of PHP in the package | ~230 | ~5,500 | ~2,500 | ~2,800 | ~28,700 |

[^league-cache]: Shared once its `ReflectionContainer` is made with `cacheResolutions: true`
    ([league/container: auto wiring](https://container.thephpleague.com/5.x/auto-wiring/)).
[^singleton]: Shared once bound with `singleton()`
    ([Laravel: service container](https://laravel.com/docs/13.x/container)).
[^has]: `has()` is true for what is bound; `get()` still builds the class.
[^symfony-phpstan]: [phpstan/phpstan-symfony](https://github.com/phpstan/phpstan-symfony) types
    it from the compiled container.
[^php-di-compile]: [PHP-DI: performances](https://php-di.org/doc/performances.html).
[^symfony-compile]: [Symfony: compiling the container](https://symfony.com/doc/current/components/dependency_injection/compilation.html).

The scripts and their full output (every message as each container gave it) are in
[`comparison/`](https://github.com/tkotosz/container/tree/main/comparison): `composer install`
there, then `php run.php`.

### When to use another one

This container does only what is above. Use one of the others when you need:

- **Speed at scale.** It reads constructors with reflection the first time each class is asked
  for, and `has()` walks the constructor chain. Symfony, and PHP-DI when compiled, do that work
  ahead of time.
- **A new object on each `get()`, or lazy objects.** Here every entry is shared, and built when
  first asked for.
- **Configuration values injected by parameter name, tags, decorators, contextual bindings,
  setter or property injection, or attributes such as `#[Inject]`.** None of these are here; a
  closure definition covers the rare case.
- **Errors before the application runs.** Symfony finds the mistakes above when it compiles. Here
  they show on the first `get()`, so a test that gets each top-level entry is the way to catch
  them.

## License

MIT
