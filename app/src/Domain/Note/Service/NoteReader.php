<?php

namespace App\Domain\Note\Service;

use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\NoteReadException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;

final readonly class NoteReader
{
    public function __construct(
        private NotePathResolver $notePathResolver,
    ) {
    }

    /**
     *
     * @throws PathTraversalException
     * @throws NoteNotFoundException
     * @throws NoteReadException
     * @throws OnlyMdJsonFilesAllowedException
     */
    public function read(string $relativePath): string
    {
        $absolutePath = $this->notePathResolver->resolveSafe($relativePath);

        return $this->readFile($absolutePath, $relativePath);
    }

    /**
     * @return array{content: string, sizeBytes: int, mtime: \DateTimeImmutable}
     *
     * @throws NoteNotFoundException
     * @throws NoteReadException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function readWithMeta(string $relativePath): array
    {
        $absolutePath = $this->notePathResolver->resolveSafe($relativePath);

        $content = $this->readFile($absolutePath, $relativePath);
        $sizeBytes = filesize($absolutePath) ?: 0;
        $mtimeTimestamp = filemtime($absolutePath) ?: time();

        return [
            'content' => $content,
            'sizeBytes' => $sizeBytes,
            'mtime' => (new \DateTimeImmutable())->setTimestamp($mtimeTimestamp),
        ];
    }

    /**
     * @throws NoteReadException
     */
    private function readFile(string $absolutePath, string $relativePath): string
    {
        $content = @file_get_contents($absolutePath);
        if ($content === false) {
            throw new NoteReadException($relativePath);
        }

        return $content;
    }
}
