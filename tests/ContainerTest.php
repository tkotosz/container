<?php

declare(strict_types=1);

namespace Tkotosz\Container\Tests;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Tkotosz\Container\CannotBuild;
use Tkotosz\Container\Container;
use Tkotosz\Container\NotFound;
use Tkotosz\Container\Tests\Fixtures\Broken;
use Tkotosz\Container\Tests\Fixtures\Chicken;
use Tkotosz\Container\Tests\Fixtures\Clock;
use Tkotosz\Container\Tests\Fixtures\Database;
use Tkotosz\Container\Tests\Fixtures\Greeter;
use Tkotosz\Container\Tests\Fixtures\Mailer;
use Tkotosz\Container\Tests\Fixtures\OutboxMailer;
use Tkotosz\Container\Tests\Fixtures\Plugins;
use Tkotosz\Container\Tests\Fixtures\Quiet;
use Tkotosz\Container\Tests\Fixtures\Reports;
use Tkotosz\Container\Tests\Fixtures\Shape;
use Tkotosz\Container\Tests\Fixtures\Signup;

/** Each class built from its constructor, or as a definition says; once; and a failure naming its chain. */
final class ContainerTest extends TestCase
{
    public function testAClassIsBuiltFromItsConstructorItsTextLeftToItsDefault(): void
    {
        $greeter = new Container()->get(Greeter::class);

        self::assertInstanceOf(Clock::class, $greeter->clock);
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
        self::assertSame($container->get(OutboxMailer::class), $container->get(Mailer::class), 'one entry, under both names');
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

        self::assertSame($greeter, new Container([Greeter::class => $greeter])->get(Greeter::class));
    }

    public function testAParameterTheContainerCanNotGiveTakesItsDefaultOrNull(): void
    {
        $container = new Container();

        self::assertNull($container->get(Quiet::class)->mailer, 'null, for no mailer');
        self::assertNotNull(new Container([Mailer::class => OutboxMailer::class])->get(Quiet::class)->mailer, 'the mailer, once there is one');
    }

    public function testHasTellsWhatItCanBuild(): void
    {
        $container = new Container([Mailer::class => OutboxMailer::class]);

        self::assertTrue($container->has(Greeter::class), 'a class built from its constructor');
        self::assertTrue($container->has(Mailer::class), 'an interface with a definition');
        self::assertTrue($container->has(Signup::class), 'a class taking it');
        self::assertFalse($container->has(Database::class), 'a text with no default');
        self::assertFalse($container->has(Reports::class), 'a class taking that');
        self::assertFalse(new Container()->has(Mailer::class), 'an interface with no definition');
        self::assertFalse($container->has('nothing'), 'not a class');
    }

    public function testAParameterGivenNothingIsAnErrorNamingTheChain(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessage('Cannot build Tkotosz\Container\Tests\Fixtures\Reports → Tkotosz\Container\Tests\Fixtures\Database: its parameter $dsn (string) has no default value: give the class a definition');

        new Container()->get(Reports::class);
    }

    public function testAnInterfaceWithNoDefinitionIsNotFound(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessage('Nothing for Tkotosz\Container\Tests\Fixtures\Mailer: an interface needs a definition');

        new Container()->get(Mailer::class);
    }

    public function testAnInterfaceAClassNeedsWithNoDefinitionIsAnErrorNamingTheChain(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessage('Nothing for Tkotosz\Container\Tests\Fixtures\Signup → Tkotosz\Container\Tests\Fixtures\Mailer: an interface needs a definition');

        new Container()->get(Signup::class);
    }

    public function testACycleIsAnErrorNamingIt(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessage('Cannot build Tkotosz\Container\Tests\Fixtures\Chicken → Tkotosz\Container\Tests\Fixtures\Egg → Tkotosz\Container\Tests\Fixtures\Chicken: it needs itself');

        new Container()->get(Chicken::class);
    }

    public function testAConstructorThatFailsIsAnErrorNamingTheChain(): void
    {
        try {
            new Container()->get(Broken::class);
            self::fail('built');
        } catch (CannotBuild $e) {
            self::assertSame('Cannot build Tkotosz\Container\Tests\Fixtures\Broken: its constructor failed: no connection', $e->getMessage());
            self::assertInstanceOf(\RuntimeException::class, $e->getPrevious());
        }
    }

    public function testADefinitionGivingAnotherClassIsAnError(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessage('Cannot build Tkotosz\Container\Tests\Fixtures\Mailer: its definition gives Tkotosz\Container\Tests\Fixtures\Clock');

        new Container([Mailer::class => static fn (): Clock => new Clock()])->get(Mailer::class);
    }

    public function testAnyNameCanHaveADefinitionAndAClosureCanGiveAnyValue(): void
    {
        $container = new Container([
            'database.dsn' => static fn (): string => 'sqlite::memory:',
            Database::class => static fn (Container $c): Database => new Database(self::text($c->get('database.dsn'))),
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

        foreach ([Greeter::class, Mailer::class, Signup::class, Quiet::class, Plugins::class] as $id) {
            self::assertTrue($container->has($id), $id);
            self::assertSame($container->get($id), $container->get($id), $id);
        }
        foreach (['nothing', Database::class, Reports::class, Shape::class] as $id) {
            self::assertFalse($container->has($id), $id);
            try {
                $container->get($id);
                self::fail("built $id");
            } catch (ContainerExceptionInterface) {
                // either error PSR-11 allows: NotFound for the name, CannotBuild for what it needs
            }
        }
    }

    public function testANameWithNothingIsNotFound(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessage('Nothing for nothing: no class has that name, and there is no definition of it');

        new Container()->get('nothing');
    }

    public function testAnAbstractClassIsNotFound(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessage('Nothing for Tkotosz\Container\Tests\Fixtures\Shape: an abstract class, or one with no public constructor, needs a definition');

        new Container()->get(Shape::class);
    }

    public function testAClosureThatFailsIsAnErrorNamingTheChain(): void
    {
        try {
            new Container([Database::class => static fn (): never => throw new \RuntimeException('no file')])->get(Reports::class);
            self::fail('built');
        } catch (CannotBuild $e) {
            self::assertSame('Cannot build Tkotosz\Container\Tests\Fixtures\Reports → Tkotosz\Container\Tests\Fixtures\Database: its definition failed: no file', $e->getMessage());
            self::assertInstanceOf(\RuntimeException::class, $e->getPrevious());
        }
    }

    public function testAClosureAskingForWhatIsMissingIsAnErrorNamingTheChain(): void
    {
        $this->expectException(CannotBuild::class);
        $this->expectExceptionMessage('Nothing for Tkotosz\Container\Tests\Fixtures\Database → database.dsn: no class has that name, and there is no definition of it');

        new Container([Database::class => static fn (Container $c): Database => new Database(self::text($c->get('database.dsn')))])->get(Database::class);
    }

    public function testAnEntryThatFailedIsTriedAgainNextTime(): void
    {
        $tries = 0;
        $container = new Container([Database::class => static function () use (&$tries): Database {
            if (++$tries === 1) {
                throw new \RuntimeException('not yet');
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

    public function testACycleIsOneHasSaysYesTo(): void
    {
        self::assertTrue(new Container()->has(Chicken::class), 'get() tells the cycle');
    }

    public function testItsErrorsAreThoseOfPsr11(): void
    {
        self::assertInstanceOf(NotFoundExceptionInterface::class, new NotFound());
        self::assertInstanceOf(ContainerExceptionInterface::class, new CannotBuild());
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : throw new \UnexpectedValueException('not a text: ' . get_debug_type($value));
    }
}
