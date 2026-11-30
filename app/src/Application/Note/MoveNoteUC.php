<?php

namespace App\Application\Note;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\InvalidMoveTargetException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\NoteMover;
use App\Domain\Note\Service\NotePathResolver;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class MoveNoteUC
{
    public function __construct(
        private NotesTree $notesTree,
        private NotePathResolver $notePathResolver,
        private NoteMover $noteMover,
        private DirectoryProvider $directoryProvider,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    /**
     * @return array{currentDirectory: string, allDirectories: string[], tree: array}
     */
    public function getMovableData(string $path): array
    {
        $this->notePathResolver->resolveSafe($path);

        $currentDirectory = dirname($path) === '.' ? '' : dirname($path);

        return [
            'currentDirectory' => $currentDirectory,
            'allDirectories' => $this->directoryProvider->getAllDirectoryPaths(),
            'tree' => $this->notesTree->getFullTree(),
        ];
    }

    /**
     *
     * @throws FileAlreadyExistsException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     * @throws InvalidMoveTargetException
     */
    public function move(string $relativePath, string $targetDirectory): FileOperationResult
    {
        $newRelativePath = $this->noteMover->move($relativePath, $targetDirectory);

        if ($newRelativePath === $relativePath) {
            return new FileOperationResult($newRelativePath);
        }

        $message = sprintf(
            "move: %s -> %s\n\nvia web ui at %s",
            $relativePath,
            $newRelativePath,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'move',
            [$relativePath, $newRelativePath],
            fn () => $this->git->commitRename($relativePath, $newRelativePath, $message),
            $newRelativePath,
        );
    }
}
