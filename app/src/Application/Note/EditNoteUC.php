<?php

namespace App\Application\Note;

use App\Application\FileOperationResult;
use App\Application\FileOperationVersioning;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\NotePathResolver;
use App\Domain\Note\Service\NoteUpdater;
use App\Infrastructure\Persistence\Git\GitNotesRepository;

final readonly class EditNoteUC
{

    public function __construct(
        private NotePathResolver $notePathResolver,
        private NoteUpdater $noteUpdater,
        private GitNotesRepository $git,
        private FileOperationVersioning $versioning,
    ) {
    }

    /**
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function edit(string $path, string $content): FileOperationResult
    {
        $absolutePath = $this->notePathResolver->resolveSafe($path);
        $this->noteUpdater->writeAtomic($absolutePath, $content);

        $message = sprintf(
            "update: %s\n\nvia web ui at %s",
            $path,
            (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
        );

        return $this->versioning->complete(
            'update',
            [$path],
            fn () => $this->git->commitFile($path, $message),
        );
    }
}
