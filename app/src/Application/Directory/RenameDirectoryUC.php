<?php

namespace App\Application\Directory;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\DirectoryRenamer;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class RenameDirectoryUC
{
    public function __construct(
        private NotesTree $notesTree,
        private DirectoryProvider $directoryProvider,
        private DirectoryRenamer $directoryRenamer,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    /**
     * @return array{currentName: string, tree: NoteTreeNode[]}
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getRenamableData(string $path): array
    {
        $this->directoryProvider->resolveSafeDirectory($path);

        return [
            'currentName' => basename($path),
            'tree' => $this->notesTree->getFullTree(),
        ];
    }

    /**
     * The result carries the new relative directory path.
     */
    public function rename(string $relativePath, string $newName): FileOperationResult
    {
        $newRelativePath = $this->directoryRenamer->rename($relativePath, $newName);

        if ($newRelativePath === $relativePath) {
            return new FileOperationResult($newRelativePath);
        }

        $message = sprintf(
            "rename dir: %s -> %s\n\nvia web ui at %s",
            $relativePath,
            $newRelativePath,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'rename dir',
            [$relativePath, $newRelativePath],
            fn () => $this->git->commitDirectoryRename($relativePath, $newRelativePath, $message),
            $newRelativePath,
        );
    }
}
