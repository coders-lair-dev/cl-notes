<?php

namespace App\Domain\Note\Service;

use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\VO\NotesDirVO;

final readonly class NotesPathSymlinkGuard
{
    public function __construct(private NotesDirVO $notesDir)
    {
    }

    /**
     * Check the original components of a canonical relative path. The empty path denotes the root.
     *
     * @throws PathTraversalException
     */
    public function check(string $relativePath): void
    {
        if ($relativePath === '') {
            return;
        }

        clearstatcache(true);
        $candidate = $this->notesDir->value();

        foreach (explode('/', $relativePath) as $component) {
            if ($component === '' || $component === '.' || $component === '..' || str_contains($component, "\0")) {
                throw new PathTraversalException();
            }

            $candidate .= DIRECTORY_SEPARATOR . $component;
            if (is_link($candidate)) {
                throw new PathTraversalException();
            }
        }
    }
}
