<?php

namespace App\Application\Note;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Service\NotePathResolver;
use App\Domain\Note\Service\NoteRenamer;
use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;

final readonly class RenameNoteUC
{
    public function __construct(
        private NotesTree $notesTree,
        private NotePathResolver $notePathResolver,
        private NoteRenamer $noteRenamer,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    public function getRenamableData(string $path): array
    {
        $this->notePathResolver->resolveSafe($path);

        return [
            'currentName' => basename($path),
            'tree' => $this->notesTree->getFullTree(),
        ];
    }

    public function rename(string $relativePath, string $newName): FileOperationResult
    {
        $newRelativePath = $this->noteRenamer->rename($relativePath, $newName);
        if ($newRelativePath === $relativePath) {
            return new FileOperationResult($newRelativePath);
        }

        $message = sprintf(
            "rename: %s -> %s\n\nvia web ui at %s",
            $relativePath,
            $newRelativePath,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'rename',
            [$relativePath, $newRelativePath],
            fn () => $this->git->commitRename($relativePath, $newRelativePath, $message),
            $newRelativePath,
        );
    }
}
