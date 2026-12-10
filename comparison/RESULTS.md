# What each container does

PHP 8.5.12, 2026-12-10. Written by `php run.php`.

## tkotosz/container dev-main

- creates a class from its constructor, with no configuration: yes
- gives the same object each time: yes
- has() for a class it can create, with no configuration: true
- has() for a class it cannot create (a `string` with no default, further down): false
- get() for that class: container error (CannotBuild, Tkotosz\Container\CannotBuild): Cannot build Tkotosz\Container\Comparison\Fixtures\Reports → Tkotosz\Container\Comparison\Fixtures\Database: its parameter $dsn (string) has no default value: give the class a definition
- a cycle: container error (CannotBuild, Tkotosz\Container\CannotBuild): Cannot build Tkotosz\Container\Comparison\Fixtures\Chicken → Tkotosz\Container\Comparison\Fixtures\Egg → Tkotosz\Container\Comparison\Fixtures\Chicken: it needs itself
- an interface with no definition: not found (NotFound, Tkotosz\Container\NotFound): Nothing for Tkotosz\Container\Comparison\Fixtures\Mailer: an interface needs a definition
- a class needing that interface: container error (CannotBuild, Tkotosz\Container\CannotBuild): Nothing for Tkotosz\Container\Comparison\Fixtures\Signup → Tkotosz\Container\Comparison\Fixtures\Mailer: an interface needs a definition
- a parameter taking null, nothing for it (?Mailer): passes null

## php-di/php-di 7.1.1

- creates a class from its constructor, with no configuration: yes
- gives the same object each time: yes
- has() for a class it can create, with no configuration: true
- has() for a class it cannot create (a `string` with no default, further down): true
- get() for that class: container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Comparison\Fixtures\Reports" cannot be resolved: Entry "Tkotosz\Container\Comparison\Fixtures\Database" cannot be resolved: Parameter $dsn of __construct() has no value defined or guessable Full definition: Object ( class = Tkotosz\Container\Comparison\Fixtures\Database lazy = false __construct( $dsn = #UNDEFINED# ) ) Full definition: Object ( class = Tkotosz\Container\Co…
- a cycle: container error (DependencyException, DI\DependencyException): Circular dependency detected while trying to resolve entry 'Tkotosz\Container\Comparison\Fixtures\Chicken': Dependencies: Tkotosz\Container\Comparison\Fixtures\Chicken -> Tkotosz\Container\Comparison\Fixtures\Egg -> Tkotosz\Container\Comparison\Fixtures\Chicken
- an interface with no definition: container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Comparison\Fixtures\Mailer" cannot be resolved: the class is not instantiable Full definition: Object ( class = #NOT INSTANTIABLE# Tkotosz\Container\Comparison\Fixtures\Mailer lazy = false )
- a class needing that interface: container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Comparison\Fixtures\Signup" cannot be resolved: Entry "Tkotosz\Container\Comparison\Fixtures\Mailer" cannot be resolved: the class is not instantiable Full definition: Object ( class = #NOT INSTANTIABLE# Tkotosz\Container\Comparison\Fixtures\Mailer lazy = false ) Full definition: Object ( class = Tkotosz\Container\Comparison\Fixtures\Signup lazy = false __construct( $mail…
- a parameter taking null, nothing for it (?Mailer): container error (InvalidDefinition, DI\Definition\Exception\InvalidDefinition): Entry "Tkotosz\Container\Comparison\Fixtures\Quiet" cannot be resolved: Entry "Tkotosz\Container\Comparison\Fixtures\Mailer" cannot be resolved: the class is not instantiable Full definition: Object ( class = #NOT INSTANTIABLE# Tkotosz\Container\Comparison\Fixtures\Mailer lazy = false ) Full definition: Object ( class = Tkotosz\Container\Comparison\Fixtures\Quiet lazy = false __construct( $mailer…

## league/container 5.2.0

- creates a class from its constructor, with no configuration: yes
- gives the same object each time: no
- has() for a class it can create, with no configuration: true
- has() for a class it cannot create (a `string` with no default, further down): true
- get() for that class: other error (TypeError, TypeError): Tkotosz\Container\Comparison\Fixtures\Database::__construct(): Argument #1 ($dsn) must be of type string, League\Container\Argument\ResolvableArgument given
- a cycle: PHP crashed:  PHP Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 2097152 bytes) in vendor/league/container/src/Argument/ArgumentResolverTrait.php on line 31 Stack trace: #0 vendo…
- an interface with no definition: not found (NotFoundException, League\Container\Exception\NotFoundException): Alias (Tkotosz\Container\Comparison\Fixtures\Mailer) is not being managed by the container or delegates
- a class needing that interface: other error (TypeError, TypeError): Tkotosz\Container\Comparison\Fixtures\Signup::__construct(): Argument #1 ($mailer) must be of type Tkotosz\Container\Comparison\Fixtures\Mailer, League\Container\Argument\ResolvableArgument given
- a parameter taking null, nothing for it (?Mailer): other error (TypeError, TypeError): Tkotosz\Container\Comparison\Fixtures\Quiet::__construct(): Argument #1 ($mailer) must be of type ?Tkotosz\Container\Comparison\Fixtures\Mailer, League\Container\Argument\ResolvableArgument given

## illuminate/container 13.46.0

- creates a class from its constructor, with no configuration: yes
- gives the same object each time: no
- has() for a class it can create, with no configuration: false
- has() for a class it cannot create (a `string` with no default, further down): false
- get() for that class: not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Comparison\Fixtures\Reports — caused by: Unresolvable dependency resolving [Parameter #0 [ <required> string $dsn ]] in class Tkotosz\Container\Comparison\Fixtures\Database
- a cycle: PHP crashed:  PHP Fatal error: Allowed memory size of 134217728 bytes exhausted (tried to allocate 2097152 bytes) in vendor/illuminate/container/Container.php on line 905 Stack trace: #0 vendor/illuminate/contain…
- an interface with no definition: not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Comparison\Fixtures\Mailer — caused by: Target [Tkotosz\Container\Comparison\Fixtures\Mailer] is not instantiable.
- a class needing that interface: not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Comparison\Fixtures\Signup — caused by: Target [Tkotosz\Container\Comparison\Fixtures\Mailer] is not instantiable while building [Tkotosz\Container\Comparison\Fixtures\Signup].
- a parameter taking null, nothing for it (?Mailer): not found (EntryNotFoundException, Illuminate\Container\EntryNotFoundException): Tkotosz\Container\Comparison\Fixtures\Quiet — caused by: Target [Tkotosz\Container\Comparison\Fixtures\Mailer] is not instantiable while building [Tkotosz\Container\Comparison\Fixtures\Quiet].

## symfony/dependency-injection 8.2.0

- creates a class from its constructor, with no configuration: yes
- gives the same object each time: yes
- has() for a class it can create, with no configuration: true
- has() for a class it cannot create (a `string` with no default, further down): container error (RuntimeException, Symfony\Component\DependencyInjection\Exception\RuntimeException) while setting up: Cannot autowire service "Tkotosz\Container\Comparison\Fixtures\Database": argument "$dsn" of method "__construct()" is type-hinted "string", you should configure its value explicitly.
- get() for that class: container error (RuntimeException, Symfony\Component\DependencyInjection\Exception\RuntimeException) while setting up: Cannot autowire service "Tkotosz\Container\Comparison\Fixtures\Database": argument "$dsn" of method "__construct()" is type-hinted "string", you should configure its value explicitly.
- a cycle: container error (ServiceCircularReferenceException, Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException) while setting up: Circular reference detected for service "Tkotosz\Container\Comparison\Fixtures\Chicken", path: "Tkotosz\Container\Comparison\Fixtures\Chicken -> Tkotosz\Container\Comparison\Fixtures\Egg -> Tkotosz\Container\Comparison\Fixtures\Chicken".
- an interface with no definition: not found (ServiceNotFoundException, Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException): You have requested a non-existent service "Tkotosz\Container\Comparison\Fixtures\Mailer".
- a class needing that interface: container error (RuntimeException, Symfony\Component\DependencyInjection\Exception\RuntimeException) while setting up: Cannot autowire service "Tkotosz\Container\Comparison\Fixtures\Signup": argument "$mailer" of method "__construct()" references interface "Tkotosz\Container\Comparison\Fixtures\Mailer" but no such service exists. Did you create an instantiable class that implements this interface?
- a parameter taking null, nothing for it (?Mailer): passes null

## PHPStan 2.4.0, what `get(Greeter::class)` is

- `Tkotosz\Container\Container`, `$c->get(Greeter::class)`: `Tkotosz\Container\Comparison\Fixtures\Greeter`
- `DI\Container`, `$c->get(Greeter::class)`: `mixed`
- `DI\Container`, `$c->make(Greeter::class)`: `mixed`
- `League\Container\Container`, `$c->get(Greeter::class)`: `mixed`
- `Illuminate\Container\Container`, `$c->get(Greeter::class)`: `Tkotosz\Container\Comparison\Fixtures\Greeter`
- `Illuminate\Container\Container`, `$c->make(Greeter::class)`: `Tkotosz\Container\Comparison\Fixtures\Greeter`
- `Symfony\Component\DependencyInjection\ContainerBuilder`, `$c->get(Greeter::class)`: `object`
- `Psr\Container\ContainerInterface`, `$c->get(Greeter::class)`: `mixed`
