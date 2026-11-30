<?php

namespace App\Application\Note;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\NoteCreator;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class CreateNoteUC
{
    public function __construct(
        private NotesTree $notesTree,
        private DirectoryProvider $directoryProvider,
        private NoteCreator $noteCreator,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    public function getRootTree(): array
    {
        return $this->notesTree->getFullTree();
    }

    /**
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getPathTree(string $path): array
    {
        $this->directoryProvider->resolveSafeDirectory($path);

        return $this->notesTree->getFullTree();
    }

    /**
     * @throws FileAlreadyExistsException
     */
    public function createNote(string $path, string $name): FileOperationResult
    {
        $newPath = $this->noteCreator->createFile($path, $name);

        $message = sprintf(
            "create: %s\n\nvia web ui at %s",
            $newPath,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'create',
            [$newPath],
            fn () => $this->git->commitFile($newPath, $message),
            $newPath,
        );
    }
}
