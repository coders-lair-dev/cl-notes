<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery;

use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Exception\InvalidNameException;
use App\Domain\Note\Exception\CannotDeleteRootDirectoryException;
use App\Domain\Note\Exception\CannotRenameRootDirectoryException;
use App\Domain\Note\Exception\DirectoryAlreadyExistsException;
use App\Domain\Note\Exception\DirectoryCreationConflictException;
use App\Domain\Note\Exception\DirectoryDeleteConfirmationMismatchException;
use App\Domain\Note\Exception\DirectoryIsNotEmptyException;
use App\Domain\Note\Exception\DirectoryMarkerCreationException;
use App\Domain\Note\Exception\DirectoryNameWithSlashesException;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\InvalidDirectoryNameException;
use App\Domain\Note\Exception\InvalidMoveTargetException;
use App\Domain\Note\Exception\NoteDeleteConfirmationMismatchException;
use App\Domain\Note\Exception\NoteFormatChangeException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\NoteReadException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use Psr\Log\LoggerInterface;

final readonly class UserErrorMessage
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    /** @return array{key: string, parameters?: array<string, string>} */
    public function fromException(\Throwable $error, string $fallback): array
    {
        return match (true) {
            $error instanceof InvalidCsrfTokenException => ['key' => 'error.csrf'],
            $error instanceof InvalidNameException, $error instanceof InvalidDirectoryNameException => [
                'key' => match ($error->getCode()) {
                    InvalidNameException::EMPTY_NAME => 'error.name.empty',
                    InvalidNameException::CONTAINS_SLASHES => 'error.name.slashes',
                    default => 'error.name.invalid',
                },
            ],
            $error instanceof DirectoryNameWithSlashesException => ['key' => 'error.name.slashes'],
            $error instanceof DirectoryAlreadyExistsException, $error instanceof DirectoryCreationConflictException => [
                'key' => 'error.directory.exists', 'parameters' => ['name' => $error->name],
            ],
            $error instanceof DirectoryNotFoundException => [
                'key' => 'error.directory.not_found', 'parameters' => ['path' => $error->path],
            ],
            $error instanceof DirectoryIsNotEmptyException => [
                'key' => 'error.directory.not_empty', 'parameters' => ['path' => $error->path],
            ],
            $error instanceof CannotDeleteRootDirectoryException => ['key' => 'error.directory.delete_root'],
            $error instanceof CannotRenameRootDirectoryException => ['key' => 'error.directory.rename_root'],
            $error instanceof DirectoryDeleteConfirmationMismatchException => [
                'key' => 'error.directory.confirmation', 'parameters' => ['name' => $error->expectedName],
            ],
            $error instanceof DirectoryMarkerCreationException => $this->unexpected(
                $error,
                $error->directoryMayRemain ? 'error.directory.may_remain' : $fallback,
            ),
            $error instanceof FileAlreadyExistsException => [
                'key' => 'error.note.exists', 'parameters' => ['name' => $error->name],
            ],
            $error instanceof NoteNotFoundException => [
                'key' => 'error.note.not_found', 'parameters' => ['path' => $error->path],
            ],
            $error instanceof NoteReadException => [
                'key' => 'error.note.read', 'parameters' => ['path' => $error->path],
            ],
            $error instanceof NoteDeleteConfirmationMismatchException => [
                'key' => 'error.note.confirmation', 'parameters' => ['name' => $error->expectedName],
            ],
            $error instanceof NoteFormatChangeException => ['key' => 'error.note.format_change'],
            $error instanceof OnlyMdJsonFilesAllowedException => ['key' => 'error.note.formats'],
            $error instanceof InvalidMoveTargetException => ['key' => 'error.note.move_target'],
            $error instanceof PathTraversalException => ['key' => 'error.path'],
            default => $this->unexpected($error, $fallback),
        };
    }

    /** @return array{key: string} */
    private function unexpected(\Throwable $error, string $fallback): array
    {
        try {
            // Exception text and process output can contain paths or credentials.
            $this->logger->error('HTTP operation failed ({operation}): {type} in {file}:{line}', [
                'operation' => $fallback,
                'type' => $error::class,
                'file' => basename($error->getFile()),
                'line' => $error->getLine(),
            ]);
        } catch (\Throwable) {
            // Preserve the operation's response if logging fails.
        }

        return ['key' => $fallback];
    }
}
