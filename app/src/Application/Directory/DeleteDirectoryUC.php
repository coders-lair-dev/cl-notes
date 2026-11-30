<?php

namespace App\Application\Directory;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryDeleteConfirmationMismatchException;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\DirectoryDeleter;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;

final readonly class DeleteDirectoryUC
{
    public function __construct(
        private NotesTree $notesTree,
        private DirectoryDeleter $directoryDeleter,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    /**
     * @return array{currentName: string, canDelete: bool, tree: NoteTreeNode[]}
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getDeletableData(string $path): array
    {
        return [
            'currentName' => basename($path),
            'canDelete' => $this->directoryDeleter->canDelete($path),
            'tree' => $this->notesTree->getFullTree(),
        ];
    }

    /**
     * The result carries the relative path of the parent directory.
     */
    public function delete(string $relativePath, string $confirmation): FileOperationResult
    {
        $expectedName = basename($relativePath);

        if ($confirmation !== $expectedName) {
            throw new DirectoryDeleteConfirmationMismatchException($expectedName);
        }

        $parentDirectory = $this->directoryDeleter->delete($relativePath);

        $message = sprintf(
            "delete dir: %s\n\nvia web ui at %s",
            $relativePath,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'delete dir',
            [$relativePath],
            fn () => $this->git->commitDirectoryDelete($relativePath, $message),
            $parentDirectory,
        );
    }
}
