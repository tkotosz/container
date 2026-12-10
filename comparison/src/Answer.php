<?php

declare(strict_types=1);

namespace Tkotosz\Container\Comparison;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Throwable;

/** What one container did when asked one question: an answer, an exception, or a crash. */
final readonly class Answer
{
    /**
     * @param 'value'|'error'|'crash' $outcome
     * @param string $text the answer, the exception's message, or what PHP printed when it crashed
     * @param 'setup'|'question'|'' $phase for an exception: thrown while setting up the container, or by the question
     * @param string $class for an exception: its class
     * @param string $previous for an exception: the message of the one before it, if any
     */
    private function __construct(
        public string $outcome,
        public string $text,
        public string $phase = '',
        public string $class = '',
        public bool $notFound = false,
        public bool $containerError = false,
        public string $previous = '',
    ) {
    }

    /** Sets the container up and asks the question, in this process. */
    public static function ask(Setup $setup, Question $question): self
    {
        try {
            $container = $setup->create($question->classes);
        } catch (Throwable $e) {
            return self::thrown('setup', $e);
        }
        try {
            return new self('value', $question->ask($container));
        } catch (Throwable $e) {
            return self::thrown('question', $e);
        }
    }

    /** What a process asking one question ended with: its answer (see `printed()`), or PHP's output when it crashed. */
    public static function fromProcess(int $status, string $output): self
    {
        if ($status !== 0) {
            return new self('crash', $output);
        }
        $answer = unserialize((string) base64_decode($output, true), ['allowed_classes' => [self::class]]);

        return $answer instanceof self ? $answer : new self('crash', "not an answer: $output");
    }

    /** The answer as one line of text, for the process that asked. */
    public function printed(): string
    {
        return base64_encode(serialize($this));
    }

    /** As RESULTS.md shows it: the answer, or the exception (its class, PSR-11 kind and message). */
    public function describe(): string
    {
        if ($this->outcome === 'value') {
            return $this->text;
        }
        if ($this->outcome === 'crash') {
            return 'PHP crashed: ' . self::shorten($this->text, 200);
        }
        $kind = match (true) {
            $this->notFound => 'not found',
            $this->containerError => 'container error',
            default => 'other error',
        };
        $previous = $this->previous !== '' && $this->previous !== $this->text ? ' — caused by: ' . $this->previous : '';

        return sprintf(
            '%s (%s, %s)%s: %s',
            $kind,
            substr(strrchr('\\' . $this->class, '\\') ?: '', 1),
            $this->class,
            $this->phase === 'setup' ? ' while setting up' : '',
            self::shorten($this->text . $previous, 400),
        );
    }

    /** @param 'setup'|'question' $phase */
    private static function thrown(string $phase, Throwable $e): self
    {
        return new self(
            'error',
            $e->getMessage(),
            $phase,
            $e::class,
            $e instanceof NotFoundExceptionInterface,
            $e instanceof ContainerExceptionInterface,
            $e->getPrevious()?->getMessage() ?? '',
        );
    }

    private static function shorten(string $text, int $length): string
    {
        return mb_strimwidth(preg_replace('/\s+/', ' ', $text) ?? $text, 0, $length, '…');
    }
}
