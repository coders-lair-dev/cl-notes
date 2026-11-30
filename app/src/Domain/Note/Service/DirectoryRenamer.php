<?php

namespace App\Domain\Note\Service;

use App\Domain\Common\Services\NameNormalizer;
use App\Domain\Common\Services\NameValidator;
use App\Domain\Note\Exception\CannotRenameRootDirectoryException;
use App\Domain\Note\Exception\DirectoryAlreadyExistsException;
use App\Domain\Note\Exception\DirectoryNameWithSlashesException;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\VO\NotesDirVO;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class DirectoryRenamer
{
    public function __construct(
        private DirectoryProvider $directoryProvider,
        private NameNormalizer $nameNormalizer,
        private NameValidator $nameValidator,
        private NotesDirVO $notesDir,
    ) {
    }

    /**
     * Rename a directory within its current parent.
     *
     * @return string New path relative to the notes root.
     *
     * @throws CannotRenameRootDirectoryException
     * @throws DirectoryAlreadyExistsException
     * @throws DirectoryNameWithSlashesException
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function rename(string $relativePath, string $newName): string
    {
        if ($relativePath === '') {
            throw new CannotRenameRootDirectoryException();
        }

        $absoluteSource = $this->directoryProvider->resolveSafeDirectory($relativePath);

        if ($absoluteSource === $this->notesDir->value()) {
            throw new CannotRenameRootDirectoryException();
        }

        $newName = $this->nameNormalizer->normalize($newName);

        if (str_contains($newName, '/') || str_contains($newName, DIRECTORY_SEPARATOR)) {
            throw new DirectoryNameWithSlashesException();
        }

        $this->nameValidator->validate($newName);

        $parentDir = dirname($absoluteSource);
        $absoluteTarget = $parentDir . DIRECTORY_SEPARATOR . $newName;

        if ($absoluteSource === $absoluteTarget) {
            return $relativePath;
        }

        if (is_link($absoluteTarget) || file_exists($absoluteTarget)) {
            throw new DirectoryAlreadyExistsException($newName);
        }

        if (!rename($absoluteSource, $absoluteTarget)) {
            throw new \RuntimeException(
                sprintf(
                    'Failed to rename directory %s to %s',
                    $relativePath,
                    $newName,
                )
            );
        }

        $parentRelative = dirname($relativePath);
        return $parentRelative === '.'
            ? $newName
            : $parentRelative . DIRECTORY_SEPARATOR . $newName;
    }
}
