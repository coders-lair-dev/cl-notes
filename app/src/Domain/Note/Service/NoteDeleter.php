<?php

namespace App\Domain\Note\Service;

use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;

final readonly class NoteDeleter
{
    public function __construct(
        private NotePathResolver $notePathResolver,
    ) {
    }

    /**
     * @return string Parent path relative to the notes root. The empty string denotes the root.
     *
     * @throws PathTraversalException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     */
    public function delete(string $relativePath): string
    {
        $absolutePath = $this->notePathResolver->resolveSafe($relativePath);

        if (!unlink($absolutePath)) {
            throw new \RuntimeException(sprintf('Failed to delete file: %s', $relativePath));
        }

        $parent = dirname($relativePath);

        return $parent === '.' ? '' : $parent;
    }
}
