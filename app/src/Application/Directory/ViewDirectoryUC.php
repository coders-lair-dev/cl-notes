<?php

namespace App\Application\Directory;

use App\Domain\Note\Dto\DirectoryEntry;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\DirectoryDeleter;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class ViewDirectoryUC
{
    public function __construct(
        private NotesTree $notesTree,
        private DirectoryProvider $directoryProvider,
        private DirectoryDeleter $directoryDeleter,
    ) {
    }

    /**
     * @return array{entries: DirectoryEntry[], canDeleteEmptyDirectory: bool, tree: NoteTreeNode[]}
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function readDirectory(string $relativePath): array
    {
        $entries = $this->directoryProvider->readDirectoryWithMeta($relativePath);

        return [
            'entries' => $entries,
            'canDeleteEmptyDirectory' => $entries === [] && $this->directoryDeleter->canDelete($relativePath),
            'tree' => $this->notesTree->getFullTree(),
        ];
    }
}
