<?php

namespace App\Application\Note;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Exception\NoteDeleteConfirmationMismatchException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\NoteDeleter;
use App\Domain\Note\Service\NotePathResolver;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;

final readonly class DeleteNoteUC
{
    public function __construct(
        private NotesTree $notesTree,
        private NotePathResolver $notePathResolver,
        private NoteDeleter $noteDeleter,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    /**
     * @return array{currentName: string, tree: array}
     *
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function getDeletableData(string $path): array
    {
        $this->notePathResolver->resolveSafe($path);

        return [
            'currentName' => basename($path),
            'tree' => $this->notesTree->getFullTree(),
        ];
    }

    /**
     * The result carries the relative path of the parent directory for the redirect.
     *
     * @throws NoteDeleteConfirmationMismatchException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function delete(string $relativePath, string $confirmation): FileOperationResult
    {
        $expectedName = basename($relativePath);

        if ($confirmation !== $expectedName) {
            throw new NoteDeleteConfirmationMismatchException($expectedName);
        }

        $parentDirectory = $this->noteDeleter->delete($relativePath);

        $message = sprintf(
            "delete: %s\n\nvia web ui at %s",
            $relativePath,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'delete',
            [$relativePath],
            fn () => $this->git->commitDelete($relativePath, $message),
            $parentDirectory,
        );
    }
}
