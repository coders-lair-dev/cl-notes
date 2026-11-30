<?php

declare(strict_types=1);

namespace App\Domain\Note\Service;

use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class NotesTree
{

    public function __construct(
        private DirectoryProvider $directoryProvider,
    ) {
    }

    /**
     * @return NoteTreeNode[]
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getFullTree(): array
    {
        return $this->directoryProvider->readDirectory();
    }

    /**
     * @param string $relativePath Directory path relative to the notes root. The empty string denotes the root.
     * @return NoteTreeNode[]
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getEntries(string $relativePath = ''): array
    {
        return $this->directoryProvider->readDirectory($relativePath);
    }


}
