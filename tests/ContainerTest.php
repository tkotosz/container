<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;
use Tkotosz\Container\CannotBuild;
use Tkotosz\Container\Container;
use Tkotosz\Container\NotFound;
use Tkotosz\Container\Tests\Fixtures\Backup;
use Tkotosz\Container\Tests\Fixtures\Broken;
use Tkotosz\Container\Tests\Fixtures\Chicken;
use Tkotosz\Container\Tests\Fixtures\Clock;
use Tkotosz\Container\Tests\Fixtures\Database;
use Tkotosz\Container\Tests\Fixtures\Game;
use Tkotosz\Container\Tests\Fixtures\Garden;
use Tkotosz\Container\Tests\Fixtures\Greeter;
use Tkotosz\Container\Tests\Fixtures\Lookup;
use Tkotosz\Container\Tests\Fixtures\Mailer;
use Tkotosz\Container\Tests\Fixtures\Message;
use Tkotosz\Container\Tests\Fixtures\Note;
use Tkotosz\Container\Tests\Fixtures\OutboxMailer;
use Tkotosz\Container\Tests\Fixtures\Paper;
use Tkotosz\Container\Tests\Fixtures\Plugins;
use Tkotosz\Container\Tests\Fixtures\Quiet;
use Tkotosz\Container\Tests\Fixtures\Reply;
use Tkotosz\Container\Tests\Fixtures\Reports;
use Tkotosz\Container\Tests\Fixtures\Seed;
use Tkotosz\Container\Tests\Fixtures\Shape;
use Tkotosz\Container\Tests\Fixtures\Signup;
use Tkotosz\Container\Tests\Fixtures\Status;
use Tkotosz\Container\Tests\Fixtures\Tree;
use Tkotosz\Container\Tests\Fixtures\Untyped;
use Tkotosz\Container\Tests\Fixtures\Welcome;
use UnexpectedValueException;

use function Safe\class_implements;
use function Safe\hrtime;

/** Autowiring, definitions, shared services, has() agreeing with get(), and errors showing the chain. */
final class ContainerTest extends TestCase
{
    public function testAClassIsBuiltFromItsConstructorItsStringLeftToItsDefault(): void
    {
        $greeter = new Container()->get(Greeter::class);

        self::assertEquals(new Clock(), $greeter->clock);
        self::assertSame('Hello', $greeter->greeting);
    }

    public function testEachEntryIsBuiltOnce(): void
    {
        $container = new Container();

        self::assertSame($container->get(Clock::class), $container->get(Greeter::class)->clock);
        self::assertSame($container->get(Greeter::class), $container->get(Greeter::class));
    }

    public function testADefinitionNamingAClassBuildsThatClass(): void
    {
        $container = new Container([Mailer::class => OutboxMailer::class]);

        self::assertInstanceOf(OutboxMailer::class, $container->get(Signup::class)->mailer);
        self::assertSame(
            $container->get(OutboxMailer::class),
            $container->get(Mailer::class),
            'one entry, under both names',
        );
    }

    public function testAClosureIsCalledOnceWithTheContainer(): void
    {
        $calls = 0;
        $container = new Container([Database::class => static function (Container $c) use (&$calls): Database {
            $calls++;

            return new Database('sqlite::memory:' . ($c->has(Clock::class) ? '' : '?'));
        }]);

        $container->get(Reports::class);
        $container->get(Database::class);

        self::assertSame(['sqlite::memory:', 1], [$container->get(Database::class)->dsn, $calls]);
    }

    public function testAnObjectIsTheEntryAsItIs(): void
    {
        $greeter = new Greeter(new Clock(), 'Hi');

        $container = new Container([Greeter::class => $greeter]);

        self::assertTrue($container->has(Greeter::class));
        self::assertSame($greeter, $container->get(Greeter::class));
    }

    public function testAParameterTheContainerCanNotGiveTakesItsDefaultOrNull(): void
    {
        $container = new Container();

        self::assertNull($container->get(Quiet::class)->mailer, 'null, for no mailer');
        self::assertNotNull(
            new Container([Mailer::class => OutboxMailer::class])->get(Quiet::class)->mailer,
            'the mailer, once there is one',
        );
    }

    public function testHasTellsWhatItCanBuild(): void
    {
        $container = new Container([Mailer::class => OutboxMailer::class]);

        self::assertTrue($container->has(Greeter::class), 'a class built from its constructor');
        self::assertTrue($container->has(Mailer::class), 'an interface with a definition');
        self::assertTrue($container->has(Signup::class), 'a class taking it');
        self::assertFalse($container->has(Database::class), 'a string with no default');
        self::assertFalse($container->has(Reports::class), 'a class taking that');
        self::assertFalse(new Container()->has(Mailer::class), 'an interface with no definition');
        self::assertFalse($container->has('nothing'), 'not a class');
    }

    public function testAParameterGivenNothingIsAnErrorNamingTheChain(): void
    {
        $container = new Container();
        $container->get(Greeter::class); // created before: not part of the chain anymore

        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessageIsOrContains(
            'Cannot build Tkotosz\Container\Tests\Fixtures\Reports → Tkotosz\Container\Tests\Fixtures\Database: '
            . 'its parameter $dsn (string) has no default value: give the class a definition',
        );

        $container->get(Reports::class);
    }

    public function testAnInterfaceWithNoDefinitionIsNotFound(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessageIsOrContains(
            'Nothing for Tkotosz\Container\Tests\Fixtures\Mailer: an interface needs a definition',
        );

        new Container()->get(Mailer::class);
    }

    public function testAnInterfaceAClassNeedsWithNoDefinitionIsAnErrorNamingTheChain(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessageIsOrContains(
            'Nothing for Tkotosz\Container\Tests\Fixtures\Signup → Tkotosz\Container\Tests\Fixtures\Mailer: '
            . 'an interface needs a definition',
        );

        new Container()->get(Signup::class);
    }

    public function testACycleIsAnErrorNamingIt(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessageIsOrContains(
            'Cannot build Tkotosz\Container\Tests\Fixtures\Chicken → Tkotosz\Container\Tests\Fixtures\Egg'
            . ' → Tkotosz\Container\Tests\Fixtures\Chicken: it needs itself',
        );

        new Container()->get(Chicken::class);
    }

    public function testAConstructorThatFailsIsAnErrorNamingTheChain(): void
    {
        try {
            new Container()->get(Broken::class);
            self::fail('built');
        } catch (CannotBuild $e) {
            self::assertSame(
                'Cannot build Tkotosz\Container\Tests\Fixtures\Broken: its constructor failed: no connection',
                $e->getMessage(),
            );
            self::assertInstanceOf(RuntimeException::class, $e->getPrevious());
        }
    }

    public function testADefinitionGivingAnotherClassIsAnError(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessageIsOrContains(
            'Cannot build Tkotosz\Container\Tests\Fixtures\Mailer: '
            . 'its definition gives Tkotosz\Container\Tests\Fixtures\Clock',
        );

        new Container([Mailer::class => static fn (): Clock => new Clock()])->get(Mailer::class);
    }

    public function testAnyNameCanHaveADefinitionAndAClosureCanGiveAnyValue(): void
    {
        $container = new Container([
            'database.dsn' => static fn (): string => 'sqlite::memory:',
            Database::class => static fn (Container $c): Database => new Database(
                self::string($c->get('database.dsn')),
            ),
        ]);

        self::assertTrue($container->has('database.dsn'));
        self::assertSame('sqlite::memory:', $container->get('database.dsn'));
        self::assertSame('sqlite::memory:', $container->get(Reports::class)->database->dsn);
    }

    public function testAVariadicParameterIsLeftEmpty(): void
    {
        $plugins = new Container([Mailer::class => OutboxMailer::class])->get(Plugins::class);

        self::assertSame([], $plugins->mailers);
    }

    public function testAHasThatSaysNoMeansGetThrowsAndOneThatSaysYesMeansItGives(): void
    {
        $container = new Container([Mailer::class => OutboxMailer::class]);

        $buildable = [
            Greeter::class,
            Mailer::class,
            Signup::class,
            Quiet::class,
            Plugins::class,
            Tree::class,
            Seed::class,
        ];
        foreach ($buildable as $id) {
            self::assertTrue($container->has($id), $id);
            self::assertSame($container->get($id), $container->get($id), $id);
        }
        foreach (['nothing', Database::class, Reports::class, Shape::class, Chicken::class] as $id) {
            self::assertFalse($container->has($id), $id);
            try {
                $container->get($id);
                self::fail("built $id");
            } catch (ContainerExceptionInterface) {
                // NotFound for the id itself, CannotBuild for a dependency: PSR-11 allows either here
            }
        }
    }

    public function testANameWithNothingIsNotFound(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessageIsOrContains(
            'Nothing for nothing: no class has that name, and there is no definition of it',
        );

        new Container()->get('nothing');
    }

    public function testAnAbstractClassIsNotFound(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessageIsOrContains(
            'Nothing for Tkotosz\Container\Tests\Fixtures\Shape: '
            . 'an abstract class, or one with no public constructor, needs a definition',
        );

        new Container()->get(Shape::class);
    }

    public function testAnEnumIsNotFound(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessageIsOrContains(
            'Nothing for Tkotosz\Container\Tests\Fixtures\Status: an enum needs a definition',
        );

        new Container()->get(Status::class);
    }

    public function testAClosureThatFailsIsAnErrorNamingTheChain(): void
    {
        try {
            new Container([
                Database::class => static fn (): never => throw new RuntimeException('no file'),
            ])->get(Reports::class);
            self::fail('built');
        } catch (CannotBuild $e) {
            self::assertSame(
                'Cannot build Tkotosz\Container\Tests\Fixtures\Reports → Tkotosz\Container\Tests\Fixtures\Database: '
                . 'its definition failed: no file',
                $e->getMessage(),
            );
            self::assertInstanceOf(RuntimeException::class, $e->getPrevious());
        }
    }

    public function testAClosureAskingForWhatIsMissingIsAnErrorNamingTheChain(): void
    {
        try {
            new Container([
                Database::class => static fn (Container $c): Database => new Database(
                    self::string($c->get('database.dsn')),
                ),
            ])->get(Database::class);
            self::fail('built');
        } catch (CannotBuild $e) {
            self::assertSame(
                'Nothing for Tkotosz\Container\Tests\Fixtures\Database → database.dsn: '
                . 'no class has that name, and there is no definition of it',
                $e->getMessage(),
            );
        }
    }

    public function testAFactoryAskingForAMissingIdGetsNotFound(): void
    {
        // so it can fall back: only the get() that asked for the factory's service sees CannotBuild
        $container = new Container(['database.dsn' => static function (Container $c): string {
            try {
                return self::string($c->get('database.url'));
            } catch (NotFoundExceptionInterface) {
                return 'sqlite::memory:';
            }
        }]);

        self::assertSame('sqlite::memory:', $container->get('database.dsn'));
    }

    public function testNothingIsCreatedWhenGetFails(): void
    {
        $clocks = 0;
        $container = new Container([Clock::class => static function () use (&$clocks): Clock {
            $clocks++;

            return new Clock();
        }]);

        try {
            $container->get(Backup::class);
            self::fail('built');
        } catch (CannotBuild) {
        }

        self::assertSame(0, $clocks, 'the Clock comes first, but the Database fails the check');
    }

    public function testAnEntryThatFailedIsTriedAgainNextTime(): void
    {
        $tries = 0;
        $container = new Container([Database::class => static function () use (&$tries): Database {
            if (++$tries === 1) {
                throw new RuntimeException('not yet');
            }

            return new Database('sqlite::memory:');
        }]);

        try {
            $container->get(Database::class);
        } catch (CannotBuild) {
        }

        self::assertSame('sqlite::memory:', $container->get(Database::class)->dsn);
        self::assertSame(2, $tries);
    }

    public function testACycleIsOneHasSaysNoTo(): void
    {
        self::assertFalse(new Container()->has(Chicken::class), 'get() names the cycle');
    }

    public function testACycleThroughAParameterTakingNullIsBuiltWithNull(): void
    {
        $container = new Container();

        self::assertTrue($container->has(Tree::class));
        self::assertNull($container->get(Tree::class)->seed, 'no seed: it would need the tree being built');
        self::assertTrue($container->has(Seed::class));
        self::assertNull($container->get(Seed::class)->tree->seed);
    }

    public function testAClassManyOthersNeedIsCheckedOnce(): void
    {
        // 24 layers of two classes, each taking both classes of the layer below: 2^24 paths from
        // the top. Checking each path again would take minutes; checking each class once is quick.
        $namespace = 'Tkotosz\Container\Tests\Generated';
        $code = "namespace $namespace;\n";
        for ($layer = 23; $layer >= 0; $layer--) {
            $below = $layer === 23 ? '' : sprintf('public L%1$dA $a, public L%1$dB $b', $layer + 1);
            $code .= "final readonly class L{$layer}A { public function __construct($below) {} }\n";
            $code .= "final readonly class L{$layer}B { public function __construct($below) {} }\n";
        }
        eval($code);

        $start = hrtime(true);
        $container = new Container();
        self::assertTrue($container->has("$namespace\\L0A"));
        self::assertIsObject($container->get("$namespace\\L0A"));
        self::assertLessThan(1.0, (hrtime(true) - $start) / 1e9, 'seconds');
    }

    public function testACheckMadeWhileAServiceIsBeingCreatedKnowsWhatIsBeingCreated(): void
    {
        // While the Tree's factory runs, the Tree is being created: a Seed would need it, so
        // has() says no (as get() would fail), and the Garden gets null.
        $container = new Container([Tree::class => static function (Container $c): Tree {
            self::assertFalse($c->has(Seed::class));
            $c->get(Garden::class);

            return new Tree();
        }]);

        $container->get(Tree::class);

        self::assertNull($container->get(Garden::class)->seed);
    }

    public function testAParameterTypedParentGetsTheParentClass(): void
    {
        $reply = new Container()->get(Reply::class);

        self::assertSame(Message::class, $reply->original::class);
    }

    public function testAClassNeedingBothSidesOfACycleIsAvailable(): void
    {
        // Rock → Paper → Scissors → Rock. Seen from the Rock, a Paper would need the Rock, so it
        // is not available. Seen from the Game, it is: what was found below the Rock is not
        // kept for the Game.
        $container = new Container();

        self::assertTrue($container->has(Game::class));
        self::assertNull($container->get(Game::class)->rock->paper);
        self::assertSame($container->get(Paper::class), $container->get(Game::class)->paper);
    }

    public function testAParameterAfterADefaultIsStillGiven(): void
    {
        self::assertInstanceOf(Clock::class, new Container()->get(Welcome::class)->clock);
    }

    public function testAParameterTypedSelfGetsTheClassDeclaringIt(): void
    {
        $note = new Container()->get(Note::class);

        self::assertSame(Message::class, get_debug_type($note->quoted));
    }

    public function testHasFollowsADefinitionToWhatItGives(): void
    {
        $f = 'Tkotosz\\Container\\Tests\\Fixtures\\';
        $definitions = [
            'missing' => [
                [Mailer::class => 'Nope'],
                "Nothing for {$f}Mailer → Nope: no class has that name, and there is no definition of it",
            ],
            'another class' => [
                [Mailer::class => Clock::class],
                "Cannot build {$f}Mailer: its definition gives {$f}Clock",
            ],
            'an object of another class' => [
                [Mailer::class => new Clock()],
                "Cannot build {$f}Mailer: its definition gives {$f}Clock",
            ],
            'itself' => [[Clock::class => Clock::class], "Cannot build {$f}Clock → {$f}Clock: it needs itself"],
        ];
        foreach ($definitions as $case => [$definition, $message]) {
            $container = new Container($definition);
            $id = array_key_first($definition);
            self::assertFalse($container->has($id), $case);
            try {
                $container->get($id);
                self::fail("built: $case");
            } catch (CannotBuild $e) {
                // the id is defined, so the error is CannotBuild, not NotFound
                self::assertSame($message, $e->getMessage(), $case);
            }
        }
        self::assertTrue(
            new Container(['mailer' => OutboxMailer::class, Mailer::class => 'mailer'])->has(Mailer::class),
            'a name that is not a class, on the way',
        );
    }

    public function testAParameterWithNoTypeTakesNull(): void
    {
        self::assertNull(new Container()->get(Untyped::class)->value);
    }

    public function testAFactoryAskingForWhatCanNotBeBuiltPassesTheErrorOn(): void
    {
        try {
            new Container(['reports' => static fn (Container $c): Reports => $c->get(Reports::class)])->get('reports');
            self::fail('built');
        } catch (CannotBuild $e) {
            self::assertSame(
                'Cannot build reports → Tkotosz\Container\Tests\Fixtures\Reports'
                . ' → Tkotosz\Container\Tests\Fixtures\Database: '
                . 'its parameter $dsn (string) has no default value: give the class a definition',
                $e->getMessage(),
            );
        }
    }

    public function testTheContainerIsAnEntryItself(): void
    {
        $container = new Container();
        $lookup = $container->get(Lookup::class);

        self::assertSame($container, $lookup->container);
        self::assertSame($container, $lookup->psr);
        self::assertTrue($container->has(ContainerInterface::class));
    }

    public function testTheContainersOwnIdsCanNotHaveADefinition(): void
    {
        foreach ([Container::class, ContainerInterface::class] as $id) {
            try {
                new Container([$id => new Container()]);
                self::fail("defined: $id");
            } catch (InvalidArgumentException $e) {
                self::assertSame("$id is the container itself: it can't have a definition", $e->getMessage());
            }
        }
    }

    public function testItsErrorsAreThoseOfPsr11(): void
    {
        self::assertContains(NotFoundExceptionInterface::class, class_implements(NotFound::class));
        self::assertContains(ContainerExceptionInterface::class, class_implements(CannotBuild::class));
    }

    private static function string(mixed $value): string
    {
        return is_string($value)
            ? $value
            : throw new UnexpectedValueException('not a string: ' . get_debug_type($value));
    }
}
