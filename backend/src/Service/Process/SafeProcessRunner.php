<?php

declare(strict_types=1);

namespace App\Service\Process;

use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * Compensating control for advisory PKSA-b35n-565h-rs4q.
 *
 * Process invocations across the codebase MUST go through this class. The
 * Code Reviewer flags any direct Process instantiation outside this file as
 * a critical finding.
 */
final class SafeProcessRunner
{
    private const ARG_PATTERN = '/^[A-Za-z0-9_\-\.\/\\\\:= ]+$/';

    /** @var list<string> */
    private const ALLOWED_BINARIES = ['wkhtmltopdf', 'php'];

    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    /**
     * @param non-empty-list<string> $command first element must be the binary, never a shell string
     * @param array<string, string>  $env     restricted environment passed to the child
     */
    public function run(array $command, array $env = [], int $timeoutSeconds = 30): string
    {
        $binary = basename($command[0]);
        if (!\in_array($binary, self::ALLOWED_BINARIES, true)) {
            throw new \LogicException(sprintf('Binary "%s" is not whitelisted in SafeProcessRunner.', $binary));
        }

        foreach ($command as $position => $argument) {
            if (!\is_string($argument) || $argument === '') {
                throw new \InvalidArgumentException(sprintf('Process argument at position %d must be a non-empty string.', $position));
            }
            if ($position === 0) {
                continue;
            }
            if (preg_match(self::ARG_PATTERN, $argument) !== 1) {
                throw new \InvalidArgumentException(sprintf('Argument %d contains forbidden characters.', $position));
            }
        }

        $process = new Process($command);
        $process->setTimeout((float) $timeoutSeconds);

        $effectiveEnv = $env === [] ? ['PATH' => (string) getenv('PATH')] : array_merge(['PATH' => (string) getenv('PATH')], $env);
        $process->setEnv($effectiveEnv);

        $this->logger->info('process.exec', [
            'binary' => $binary,
            'argc' => \count($command) - 1,
        ]);

        try {
            $process->mustRun();
        } catch (ProcessFailedException $e) {
            $this->logger->error('process.failed', [
                'binary' => $binary,
                'exit_code' => $process->getExitCode(),
            ]);
            throw $e;
        }

        return $process->getOutput();
    }
}
