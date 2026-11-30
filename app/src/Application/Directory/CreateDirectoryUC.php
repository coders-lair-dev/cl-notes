<?php

namespace App\Application\Directory;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\DirectoryCreator;
use App\Domain\Note\Service\DirectoryMarker;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class CreateDirectoryUC
{
    public function __construct(
        private NotesTree $notesTree,
        private DirectoryProvider $directoryProvider,
        private DirectoryCreator $directoryCreator,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    /** @return NoteTreeNode[] */
    public function getRootTree(): array
    {
        return $this->notesTree->getFullTree();
    }

    /**
     * @return NoteTreeNode[]
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getPathTree(string $path): array
    {
        $this->directoryProvider->resolveSafeDirectory($path);

        return $this->getRootTree();
    }

    public function createDirectory(string $path, string $name): FileOperationResult
    {
        $newPath = $this->directoryCreator->createDirectory($path, $name);
        $markerPath = $newPath . DIRECTORY_SEPARATOR . DirectoryMarker::NAME;
        $message = sprintf(
            "create dir: %s\n\nvia web ui at %s",
            $newPath,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'create dir',
            [$markerPath],
            fn () => $this->git->commitFile($markerPath, $message),
            $newPath,
        );
    }
}
