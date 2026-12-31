<?php

declare(strict_types=1);

namespace App\Tests\Responder;

use App\Responder\ConsoleErrorResponder;
use App\Service\ErrorTextRedactor;
use App\Service\TranslationService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Exception\CommandNotFoundException;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class ConsoleErrorResponderTest extends TestCase
{
    private ConsoleErrorResponder $responder;

    private TranslationService $translator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->translator = new TranslationService('en', dirname(__DIR__, 2) . '/src/resources/translations');
        $this->responder = new ConsoleErrorResponder(new ErrorTextRedactor(), $this->translator);
    }

    public function testShouldHandleLetsConsoleUsageExceptionsPassThroughInInteractiveMode(): void
    {
        $error = new CommandNotFoundException('Command "foo" is not defined.');

        self::assertFalse($this->responder->shouldHandle($error, new ArrayInput([])));
        self::assertTrue($this->responder->shouldHandle(new \RuntimeException('boom'), new ArrayInput([])));
        self::assertTrue($this->responder->shouldHandle($error, new ArgvInput(['stud', 'foo', '--agent'])));
    }

    public function testNormalVerbosityShowsConciseErrorAndHintWithoutTrace(): void
    {
        $output = new BufferedOutput(OutputInterface::VERBOSITY_NORMAL);
        $exitCode = $this->responder->respond(
            new \RuntimeException('Boom with Bearer secret123'),
            new ArrayInput([]),
            $output,
        );

        $text = $output->fetch();
        self::assertSame(1, $exitCode);
        self::assertTrue(str_contains($text, $this->translator->trans('error.unexpected')));
        self::assertTrue(str_contains($text, '-v'));
        self::assertFalse(str_contains($text, 'RuntimeException'));
        self::assertFalse(str_contains($text, 'secret123'));
    }

    public function testInteractiveModeWritesToErrorOutputWhenAvailable(): void
    {
        $stderr = new BufferedOutput(OutputInterface::VERBOSITY_NORMAL);
        $consoleOutput = $this->createStub(ConsoleOutputInterface::class);
        $consoleOutput->method('getErrorOutput')->willReturn($stderr);
        $consoleOutput->method('isVerbose')->willReturn(false);

        $exitCode = $this->responder->respond(
            new \RuntimeException('boom'),
            new ArrayInput([]),
            $consoleOutput,
        );

        self::assertSame(1, $exitCode);
        self::assertTrue(str_contains($stderr->fetch(), $this->translator->trans('error.unexpected')));
    }

    public function testVerboseIncludesRedactedTechnicalDetailsWithoutStackTrace(): void
    {
        $output = new BufferedOutput(OutputInterface::VERBOSITY_VERBOSE);
        $exitCode = $this->responder->respond(
            new \RuntimeException('Failed with Bearer secret123', 42),
            new ArrayInput([]),
            $output,
        );

        $text = $output->fetch();
        self::assertSame(42, $exitCode);
        self::assertTrue(str_contains($text, 'RuntimeException'));
        self::assertFalse(str_contains($text, 'secret123'));
        self::assertFalse(str_contains($text, '#0 '));
    }

    public function testDebugIncludesRedactedStackTrace(): void
    {
        $output = new BufferedOutput(OutputInterface::VERBOSITY_DEBUG);
        $exitCode = $this->responder->respond(
            new \RuntimeException('Failed with token=mySecret'),
            new ArrayInput([]),
            $output,
        );

        $text = $output->fetch();
        self::assertSame(1, $exitCode);
        self::assertTrue(str_contains($text, '#0 '));
        self::assertFalse(str_contains($text, 'mySecret'));
    }

    public function testAgentModeEmitsStructuredRedactedJsonError(): void
    {
        $definition = new InputDefinition([new InputOption('agent', null, InputOption::VALUE_NONE)]);
        $input = new ArrayInput(['--agent' => true], $definition);
        $output = new BufferedOutput(OutputInterface::VERBOSITY_DEBUG);

        $exitCode = $this->responder->respond(
            new \RuntimeException('Request failed: Bearer topSecret'),
            $input,
            $output,
        );

        self::assertSame(1, $exitCode);
        $payload = json_decode(trim($output->fetch()), true, 512, JSON_THROW_ON_ERROR);
        self::assertFalse($payload['success']);
        self::assertFalse(str_contains((string) $payload['error'], 'topSecret'));
        self::assertTrue(str_contains((string) $payload['error'], '*** REDACTED ***'));
    }

    public function testAgentModeFallsBackToUnexpectedMessageWhenExceptionMessageIsEmpty(): void
    {
        $input = new ArgvInput(['stud', 'foo', '--agent']);
        $output = new BufferedOutput();

        $exitCode = $this->responder->respond(new \RuntimeException('', 300), $input, $output);

        self::assertSame(1, $exitCode);
        $payload = json_decode(trim($output->fetch()), true, 512, JSON_THROW_ON_ERROR);
        self::assertFalse($payload['success']);
        self::assertSame($this->translator->trans('error.unexpected'), $payload['error']);
    }
}
