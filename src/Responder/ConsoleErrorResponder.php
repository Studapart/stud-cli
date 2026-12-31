<?php

declare(strict_types=1);

namespace App\Responder;

use App\Response\AgentJsonResponse;
use App\Service\ErrorTextRedactor;
use App\Service\TranslationService;
use Symfony\Component\Console\Exception\ExceptionInterface as ConsoleExceptionInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Renders uncaught CLI exceptions as clean, verbosity-aware user-facing errors
 * (or structured JSON in --agent mode), with secrets redacted at every verbosity level.
 */
final class ConsoleErrorResponder
{
    public function __construct(
        private readonly ErrorTextRedactor $redactor,
        private readonly TranslationService $translator,
    ) {
    }

    public function shouldHandle(\Throwable $error, InputInterface $input): bool
    {
        return $this->isAgentMode($input) || ! $error instanceof ConsoleExceptionInterface;
    }

    public function respond(\Throwable $error, InputInterface $input, OutputInterface $output): int
    {
        $exitCode = $this->resolveExitCode($error);

        if ($this->isAgentMode($input)) {
            return $this->respondAgentError($error, $output, $exitCode);
        }

        return $this->respondInteractiveError($error, $input, $output, $exitCode);
    }

    private function respondAgentError(\Throwable $error, OutputInterface $output, int $exitCode): int
    {
        $message = $this->redactor->redact(trim($error->getMessage()));
        if ($message === '') {
            $message = $this->translator->trans('error.unexpected');
        }

        $payload = (new AgentJsonResponse(false, error: $message))->toPayload();
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $output->writeln($json !== false ? $json : '{"success":false,"error":"Unexpected error"}');

        return $exitCode;
    }

    private function respondInteractiveError(
        \Throwable $error,
        InputInterface $input,
        OutputInterface $output,
        int $exitCode,
    ): int {
        $errorOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
        $io = new SymfonyStyle($input, $errorOutput);
        $summary = $this->translator->trans('error.unexpected');

        if (! $output->isVerbose()) {
            $io->error([$summary, $this->translator->trans('error.unexpected_hint')]);

            return $exitCode;
        }

        $io->error($summary);
        $details = $this->redactor->redact(sprintf('%s: %s', $error::class, trim($error->getMessage())));
        $io->text(['', ' Technical details: ' . $details]);

        if ($output->isDebug()) {
            $trace = $this->redactor->redact($error->getTraceAsString());
            if ($trace !== '') {
                $io->text(['', $trace]);
            }
        }

        return $exitCode;
    }

    private function isAgentMode(InputInterface $input): bool
    {
        if ($input->hasOption('agent') && (bool) $input->getOption('agent')) {
            return true;
        }

        return $input->hasParameterOption('--agent', true);
    }

    private function resolveExitCode(\Throwable $error): int
    {
        $code = $error->getCode();
        if (is_int($code) && $code >= 1 && $code <= 255) {
            return $code;
        }

        return 1;
    }
}
