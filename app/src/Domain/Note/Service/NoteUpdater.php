<?php

namespace App\Domain\Note\Service;

use Random\RandomException;

final readonly class NoteUpdater
{
    private const int RANDOM_BYTES_LENGTH = 8;

    /**
     * Write to a temporary file beside the existing note before replacing it atomically.
     */
    public function writeAtomic(string $absolutePath, string $content): void
    {
        try {
            $tempPath = $absolutePath . '.tmp.' . bin2hex(random_bytes(self::RANDOM_BYTES_LENGTH));
        } catch (RandomException $e) {
            throw new \RuntimeException($e->getMessage(), $e->getCode(), $e);
        }

        // Check for dangling symlinks because fopen() in xb mode can create their targets.
        clearstatcache(true, $tempPath);
        try {
            $tempStat = @lstat($tempPath);
        } catch (\ErrorException) {
            // A custom error handler can turn even a suppressed lstat() warning into an exception.
            $tempStat = false;
        }
        if ($tempStat !== false) {
            throw new \RuntimeException(sprintf('Failed to write temp file: %s', $tempPath));
        }

        $tempFile = fopen($tempPath, 'xb');
        if ($tempFile === false) {
            throw new \RuntimeException(sprintf('Failed to write temp file: %s', $tempPath));
        }

        try {
            $written = fwrite($tempFile, $content);
            if ($written === false || $written !== strlen($content) || !fclose($tempFile)) {
                throw new \RuntimeException(sprintf('Failed to write temp file: %s', $tempPath));
            }

            if (!rename($tempPath, $absolutePath)) {
                throw new \RuntimeException(sprintf('Failed to rename temp file to: %s', $absolutePath));
            }
        } catch (\Throwable $failure) {
            try {
                try {
                    if (is_resource($tempFile)) {
                        @fclose($tempFile);
                    }
                } finally {
                    @unlink($tempPath);
                }
            } catch (\Throwable) {
                // Preserve the original failure if cleanup fails.
            }

            throw $failure;
        }
    }
}
