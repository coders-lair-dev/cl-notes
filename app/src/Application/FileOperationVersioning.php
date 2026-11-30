<?php

namespace App\Application;

use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Exception\ProcessFailedException;

final readonly class FileOperationVersioning
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    /**
     * @param non-empty-list<string> $affectedPaths
     * @param \Closure(): void $commit
     */
    public function complete(
        string $operation,
        array $affectedPaths,
        \Closure $commit,
        ?string $resultPath = null,
    ): FileOperationResult {
        try {
            $commit();
        } catch (\Exception $e) {
            $this->logFailure($operation, $affectedPaths, $e);

            return new FileOperationResult($resultPath, gitFailed: true);
        }

        return new FileOperationResult($resultPath);
    }

    /** @param non-empty-list<string> $paths */
    private function logFailure(string $operation, array $paths, \Exception $e): void
    {
        // ProcessFailedException includes stdout, which can contain arbitrary data. Log stderr instead.
        if ($e instanceof ProcessFailedException) {
            $process = $e->getProcess();
            $reason = sprintf('Git exit %d: %s', $process->getExitCode(), trim($process->getErrorOutput()));
        } else {
            $reason = $e->getMessage();
        }

        $message = 'Git versioning failed after {operation} for {paths}: {type}: {reason}';
        $context = [
            'operation' => $operation,
            'paths' => json_encode($paths, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE),
            'type' => $e::class,
            'reason' => json_encode(substr($reason, 0, 4096), JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE),
        ];

        try {
            $this->logger->error($message, $context);
        } catch (\Throwable) {
            try {
                @error_log(strtr($message, [
                    '{operation}' => $context['operation'],
                    '{paths}' => $context['paths'],
                    '{type}' => $context['type'],
                    '{reason}' => $context['reason'],
                ]));
            } catch (\Throwable) {
                // Preserve the filesystem operation result if logging fails.
            }
        }
    }
}
