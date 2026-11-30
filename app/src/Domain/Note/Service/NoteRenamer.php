<?php

namespace App\Domain\Note\Service;

use App\Domain\Common\Services\NameNormalizer;
use App\Domain\Common\Services\NameValidator;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\NoteFormatChangeException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;

final readonly class NoteRenamer
{
    public function __construct(
        private NotePathResolver $notePathResolver,
        private NameNormalizer $nameNormalizer,
        private NameValidator $nameValidator,
    ) {
    }

    /**
     * Rename a note within its current directory.
     *
     * @return string New path relative to the notes root.
     *
     * @throws FileAlreadyExistsException
     * @throws NoteFormatChangeException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function rename(string $relativePath, string $newName): string
    {
        $absoluteSource = $this->notePathResolver->resolveSafe($relativePath);

        $newName = $this->nameNormalizer->normalize($newName);

        $this->nameValidator->validate($newName);

        $sourceExtension = $this->notePathResolver->extensionOf($absoluteSource);
        if (!$this->notePathResolver->hasSupportedExtension($newName)) {
            $newName .= '.' . $sourceExtension;
        } elseif ($this->notePathResolver->extensionOf($newName) !== $sourceExtension) {
            throw new NoteFormatChangeException();
        }

        $directory = dirname($absoluteSource);
        $absoluteTarget = $directory . DIRECTORY_SEPARATOR . $newName;

        if ($absoluteTarget === $absoluteSource) {
            return $relativePath;
        }

        if (is_link($absoluteTarget) || file_exists($absoluteTarget)) {
            throw new FileAlreadyExistsException($newName);
        }

        if (!rename($absoluteSource, $absoluteTarget)) {
            throw new \RuntimeException(sprintf('Failed to rename %s to %s', $relativePath, $newName));
        }

        return dirname($relativePath) === '.' ? $newName : dirname($relativePath) . DIRECTORY_SEPARATOR . $newName;
    }
}
