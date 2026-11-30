<?php

namespace App\Domain\Note\Service;

use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\VO\NotesDirVO;

final readonly class NotePathResolver
{
    /** @var string[] */
    public const array SUPPORTED_EXTENSIONS = ['.md', '.json'];

    public function __construct(
        private NotesDirVO $notesDir,
        private NotesPathSymlinkGuard $symlinkGuard,
    ) {
    }

    /**
     * Resolve a relative note path to an existing file within the physical notes root.
     *
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function resolveSafe(string $relativePath): string
    {
        if (!$this->hasSupportedExtension($relativePath)) {
            throw new OnlyMdJsonFilesAllowedException();
        }

        $this->symlinkGuard->check($relativePath);

        $candidate = $this->notesDir->value() . DIRECTORY_SEPARATOR . $relativePath;
        $resolved = realpath($candidate);

        if ($resolved === false || !is_file($resolved)) {
            throw new NoteNotFoundException($relativePath);
        }

        if (!str_starts_with($resolved, $this->notesDir->value() . DIRECTORY_SEPARATOR)) {
            throw new PathTraversalException();
        }

        return $resolved;
    }

    public function hasSupportedExtension(string $relativePath): bool
    {
        foreach (self::SUPPORTED_EXTENSIONS as $extension) {
            if (str_ends_with($relativePath, $extension)) {
                return true;
            }
        }

        return false;
    }

    public function isMarkdown(string $path): bool
    {
        return $this->extensionOf($path) === 'md';
    }

    /**
     * @return string Lowercase extension without the dot, or an empty string if there is no extension.
     */
    public function extensionOf(string $relativePath): string
    {
        return strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
    }

    public function isJson(string $path): bool
    {
        return $this->extensionOf($path) === 'json';
    }
}
