# What each container does

PHP 8.5.12, 2026-12-09. Written by `php run.php`.

## tkotosz/container dev-main

- builds a class from its constructor, with no configuration: yes (Tkotosz\Container\Tests\Fixtures\Clock, "Hello")
- gives the same object each time: yes
- has() for a class it can build, with no configuration: true
- has() for a class it cannot build (a `string` with no default, further down): false
- get() for that class: container error (CannotBuild, Tkotosz\Container\CannotBuild): Cannot build Tkotosz\Container\Tests\Fixtures\Reports → Tkotosz\Container\Tests\Fixtures\Database: its parameter $dsn (string) has no default value: give the class a definition
- a cycle: container error (CannotBuild, Tkotosz\Container\CannotBuild): Cannot build Tkotosz\Container\Tests\Fixtures\Chicken → Tkotosz\Container\Tests\Fixtures\Egg → Tkotosz\Container\Tests\Fixtures\Chicken: it needs itself
- an interface with no definition: not found (NotFound, Tkotosz\Container\NotFound): Nothing for Tkotosz\Container\Tests\Fixtures\Mailer: an interface needs a definition
- a class needing that interface: container error (CannotBuild, Tkotosz\Container\CannotBuild): Nothing for Tkotosz\Container\Tests\Fixtures\Signup → Tkotosz\Container\Tests\Fixtures\Mailer: an interface needs a definition
- a parameter taking null, nothing for it (?Mailer): built, mailer: null

## php-di/php-di 7.1.1

- builds a class from its constructor, with no configuration: yes (Tkotosz\Container\Tests\Fixtures\Clock, "Hello")
- gives the same object each time: yes
- has() for a class it can build, with no configuration: true
- has() for a class it cannot build (a `string` with no default, further down): true
- get() for that class: container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Tests\Fixtures\Reports" cannot be resolved: Entry "Tkotosz\Container\Tests\Fixtures\Database" cannot be resolved: Parameter $dsn of __construct() has no value defined or guessable Full definition: Object ( class = Tkotosz\Container\Tests\Fixtures\Database lazy = false __construct( $dsn = #UNDEFINED# ) ) Full definition: Object ( class = Tkotosz\Container\Tests\Fixtures\Re…
- a cycle: container error (DependencyException, DI\DependencyException): Circular dependency detected while trying to resolve entry 'Tkotosz\Container\Tests\Fixtures\Chicken': Dependencies: Tkotosz\Container\Tests\Fixtures\Chicken -> Tkotosz\Container\Tests\Fixtures\Egg -> Tkotosz\Container\Tests\Fixtures\Chicken
- an interface with no definition: container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Tests\Fixtures\Mailer" cannot be resolved: the class is not instantiable Full definition: Object ( class = #NOT INSTANTIABLE# Tkotosz\Container\Tests\Fixtures\Mailer lazy = false )
- a class needing that interface: container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Tests\Fixtures\Signup" cannot be resolved: Entry "Tkotosz\Container\Tests\Fixtures\Mailer" cannot be resolved: the class is not instantiable Full definition: Object ( class = #NOT INSTANTIABLE# Tkotosz\Container\Tests\Fixtures\Mailer lazy = false ) Full definition: Object ( class = Tkotosz\Container\Tests\Fixtures\Signup lazy = false __construct( $mailer = get(Tkotosz\Con…
- a parameter taking null, nothing for it (?Mailer): container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Tests\Fixtures\Quiet" cannot be resolved: Entry "Tkotosz\Container\Tests\Fixtures\Mailer" cannot be resolved: the class is not instantiable Full definition: Object ( class = #NOT INSTANTIABLE# Tkotosz\Container\Tests\Fixtures\Mailer lazy = false ) Full definition: Object ( class = Tkotosz\Container\Tests\Fixtures\Quiet lazy = false __construct( $mailer = get(Tkotosz\Conta…

## league/container 5.2.0

- builds a class from its constructor, with no configuration: yes (Tkotosz\Container\Tests\Fixtures\Clock, "Hello")
- gives the same object each time: no: a new one each time
- has() for a class it can build, with no configuration: true
- has() for a class it cannot build (a `string` with no default, further down): true
- get() for that class: other error (TypeError, TypeError): Tkotosz\Container\Tests\Fixtures\Database::__construct(): Argument #1 ($dsn) must be of type string, League\Container\Argument\ResolvableArgument given
- a cycle: PHP crashed: PHP Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 2097152 bytes) in vendor/league/container/src/Argument/ArgumentResolverTrait.php on line 31 Stack trace: #0 vendor…
- an interface with no definition: not found (NotFoundException, League\Container\Exception\NotFoundException): Alias (Tkotosz\Container\Tests\Fixtures\Mailer) is not being managed by the container or delegates
- a class needing that interface: other error (TypeError, TypeError): Tkotosz\Container\Tests\Fixtures\Signup::__construct(): Argument #1 ($mailer) must be of type Tkotosz\Container\Tests\Fixtures\Mailer, League\Container\Argument\ResolvableArgument given
- a parameter taking null, nothing for it (?Mailer): other error (TypeError, TypeError): Tkotosz\Container\Tests\Fixtures\Quiet::__construct(): Argument #1 ($mailer) must be of type ?Tkotosz\Container\Tests\Fixtures\Mailer, League\Container\Argument\ResolvableArgument given

## illuminate/container v13.46.0

- builds a class from its constructor, with no configuration: yes (Tkotosz\Container\Tests\Fixtures\Clock, "Hello")
- gives the same object each time: no: a new one each time
- has() for a class it can build, with no configuration: false
- has() for a class it cannot build (a `string` with no default, further down): false
- get() for that class: not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Tests\Fixtures\Reports — caused by: Unresolvable dependency resolving [Parameter #0 [ <required> string $dsn ]] in class Tkotosz\Container\Tests\Fixtures\Database
- a cycle: PHP crashed: PHP Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 2097152 bytes) in vendor/illuminate/container/Container.php on line 1285 Stack trace: #0 vendor/illuminate/contain…
- an interface with no definition: not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Tests\Fixtures\Mailer — caused by: Target [Tkotosz\Container\Tests\Fixtures\Mailer] is not instantiable.
- a class needing that interface: not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Tests\Fixtures\Signup — caused by: Target [Tkotosz\Container\Tests\Fixtures\Mailer] is not instantiable while building [Tkotosz\Container\Tests\Fixtures\Signup].
- a parameter taking null, nothing for it (?Mailer): not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Tests\Fixtures\Quiet — caused by: Target [Tkotosz\Container\Tests\Fixtures\Mailer] is not instantiable while building [Tkotosz\Container\Tests\Fixtures\Quiet].

## symfony/dependency-injection v8.2.0

- builds a class from its constructor, with no configuration: yes (Tkotosz\Container\Tests\Fixtures\Clock, "Hello")
- gives the same object each time: yes
- has() for a class it can build, with no configuration: true
- has() for a class it cannot build (a `string` with no default, further down): container error (RuntimeException, Symfony\Component\DependencyInjection\Exception\RuntimeException): Cannot autowire service "Tkotosz\Container\Tests\Fixtures\Database": argument "$dsn" of method "__construct()" is type-hinted "string", you should configure its value explicitly.
- get() for that class: container error (RuntimeException, Symfony\Component\DependencyInjection\Exception\RuntimeException): Cannot autowire service "Tkotosz\Container\Tests\Fixtures\Database": argument "$dsn" of method "__construct()" is type-hinted "string", you should configure its value explicitly.
- a cycle: container error (ServiceCircularReferenceException, Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException): Circular reference detected for service "Tkotosz\Container\Tests\Fixtures\Chicken", path: "Tkotosz\Container\Tests\Fixtures\Chicken -> Tkotosz\Container\Tests\Fixtures\Egg -> Tkotosz\Container\Tests\Fixtures\Chicken".
- an interface with no definition: not found (ServiceNotFoundException, Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException): You have requested a non-existent service "Tkotosz\Container\Tests\Fixtures\Mailer".
- a class needing that interface: container error (RuntimeException, Symfony\Component\DependencyInjection\Exception\RuntimeException): Cannot autowire service "Tkotosz\Container\Tests\Fixtures\Signup": argument "$mailer" of method "__construct()" references interface "Tkotosz\Container\Tests\Fixtures\Mailer" but no such service exists. Did you create an instantiable class that implements this interface?
- a parameter taking null, nothing for it (?Mailer): built, mailer: null

## PHPStan 2.4.0, what get(Greeter::class) is

- `Tkotosz\Container\Container`, `$c->get(Greeter::class)`: `Tkotosz\Container\Tests\Fixtures\Greeter`
- `DI\Container`, `$c->get(Greeter::class)`: `mixed`
- `DI\Container`, `$c->make(Greeter::class)`: `mixed`
- `League\Container\Container`, `$c->get(Greeter::class)`: `mixed`
- `Illuminate\Container\Container`, `$c->get(Greeter::class)`: `Tkotosz\Container\Tests\Fixtures\Greeter`
- `Illuminate\Container\Container`, `$c->make(Greeter::class)`: `Tkotosz\Container\Tests\Fixtures\Greeter`
- `Symfony\Component\DependencyInjection\ContainerBuilder`, `$c->get(Greeter::class)`: `object`
- `Psr\Container\ContainerInterface`, `$c->get(Greeter::class)`: `mixed`
