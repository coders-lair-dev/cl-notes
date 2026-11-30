<?php

namespace App\Domain\Note\Service;

use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\InvalidMoveTargetException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\VO\NotesDirVO;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class NoteMover
{
    public function __construct(
        private NotePathResolver $notePathResolver,
        private DirectoryProvider $directoryProvider,
        private NotesDirVO $notesDir,
    ) {
    }

    /**
     * Keep the original filename when moving a note.
     *
     * @return string New path relative to the notes root.
     *
     * @throws FileAlreadyExistsException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     * @throws InvalidMoveTargetException
     * @throws DirectoryNotFoundException
     */
    public function move(string $relativePath, string $targetDirectoryPath): string
    {
        $absoluteSource = $this->notePathResolver->resolveSafe($relativePath);

        try {
            $absoluteTargetDir = $targetDirectoryPath === ''
                ? $this->notesDir->value()
                : $this->directoryProvider->resolveSafeDirectory($targetDirectoryPath);
        } catch (PathTraversalException $e) {
            throw new InvalidMoveTargetException($e);
        }

        $fileName = basename($absoluteSource);
        $absoluteTarget = $absoluteTargetDir . DIRECTORY_SEPARATOR . $fileName;

        if ($absoluteSource === $absoluteTarget) {
            return $relativePath;
        }

        if (is_link($absoluteTarget) || file_exists($absoluteTarget)) {
            throw new FileAlreadyExistsException($fileName);
        }

        if (!rename($absoluteSource, $absoluteTarget)) {
            throw new \RuntimeException(
                sprintf(
                    'Failed to move %s to %s',
                    $relativePath,
                    $targetDirectoryPath,
                )
            );
        }

        return $targetDirectoryPath === ''
            ? $fileName
            : $targetDirectoryPath . DIRECTORY_SEPARATOR . $fileName;
    }
}
