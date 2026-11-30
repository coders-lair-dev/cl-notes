<?php

namespace App\Domain\Note\Service;

use App\Domain\Common\Exception\InvalidNameException;
use App\Domain\Common\Services\NameNormalizer;
use App\Domain\Note\Exception\DirectoryCreationConflictException;
use App\Domain\Note\Exception\DirectoryMarkerCreationException;
use App\Domain\Note\Exception\InvalidDirectoryNameException;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\VO\NotesDirVO;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class DirectoryCreator
{
    public function __construct(
        private DirectoryProvider $directoryProvider,
        private NameNormalizer $nameNormalizer,
        private NotesDirVO $notesDir,
        private DirectoryMarker $marker,
    ) {
    }

    /**
     * Create a directory with an empty .gitkeep and return its path relative to the notes root.
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     * @throws \InvalidArgumentException If the name is invalid.
     * @throws \RuntimeException If the destination exists or creation fails.
     */
    public function createDirectory(string $parentPath, string $name): string
    {
        if (trim($name) === '') {
            throw new InvalidDirectoryNameException('Name must not be empty', InvalidNameException::EMPTY_NAME);
        }

        $absoluteParent = $parentPath === ''
            ? $this->notesDir->value()
            : $this->directoryProvider->resolveSafeDirectory($parentPath);

        $name = $this->nameNormalizer->normalize($name);

        if (str_contains($name, DIRECTORY_SEPARATOR) || str_contains($name, '\\')) {
            throw new InvalidDirectoryNameException('Name must not contain slashes', InvalidNameException::CONTAINS_SLASHES);
        }

        if ($name === '' || str_starts_with($name, '.')) {
            throw new InvalidDirectoryNameException('Invalid name');
        }

        $absoluteTarget = $absoluteParent . DIRECTORY_SEPARATOR . $name;

        if (is_link($absoluteTarget) || file_exists($absoluteTarget)) {
            throw new DirectoryCreationConflictException($name);
        }

        if (!@mkdir($absoluteTarget, 0775)) {
            throw new \RuntimeException(sprintf('Failed to create directory: %s', $name));
        }

        $relativeTarget = substr($absoluteTarget, strlen($this->notesDir->value()) + 1);
        if (!$this->marker->create($absoluteTarget . DIRECTORY_SEPARATOR . DirectoryMarker::NAME)) {
            $message = sprintf('Failed to create .gitkeep in directory: %s', $relativeTarget);
            $directoryMayRemain = !@rmdir($absoluteTarget);
            if ($directoryMayRemain) {
                $message .= '. The directory may still exist.';
            }

            throw new DirectoryMarkerCreationException($message, $directoryMayRemain);
        }

        return $relativeTarget;
    }
}
