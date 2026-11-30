<?php

namespace App\Infrastructure\Delivery\Note\Http\Move;

use App\Application\Note\MoveNoteUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\InvalidMoveTargetException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Note\Http\Move\Dto\MoveNoteRequestDto;
use App\Infrastructure\Routing\NotesUrlGenerator;

final readonly class MoveNoteManager
{
    public function __construct(
        private MoveNoteUC $moveNoteUC,
        private CsrfChecker $csrfChecker,
        private NotesUrlGenerator $urls,
    ) {
    }

    /**
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function getMoveFormData(string $path): array
    {
        $movableData = $this->moveNoteUC->getMovableData($path);

        return [
            'path' => $path,
            'activePath' => $path,
            'currentDirectory' => $movableData['currentDirectory'],
            'allDirectories' => $movableData['allDirectories'],
            'tree' => $movableData['tree'],
        ];
    }

    /**
     * @return array{parameters: array{activePath: string, path: string}, warning: ?string}
     *
     * @throws InvalidCsrfTokenException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     * @throws FileAlreadyExistsException
     * @throws InvalidMoveTargetException
     */
    public function move(string $path, MoveNoteRequestDto $moveNoteRequestDto): array
    {
        $this->csrfChecker->check(
            csrfTokenId: CsrfTokenId::noteMove($path),
            token: $moveNoteRequestDto->token
        );

        $targetDirectory = $moveNoteRequestDto->targetDirectory;
        $fileName = basename($path);
        $destination = $targetDirectory === '' ? $fileName : $targetDirectory.'/'.$fileName;

        // The move form strips CR/LF from the target. Nginx cannot route LF in a path.
        if (str_contains($targetDirectory, "\r") || str_contains($destination, "\n")
            || $this->urls->tryGenerate('note_view', $destination) === null
        ) {
            throw new InvalidMoveTargetException();
        }

        $result = $this->moveNoteUC->move($path, $targetDirectory);

        return [
            'parameters' => ['activePath' => $path, 'path' => $result->path],
            'warning' => $result->gitFailed ? 'note.move.git_failed' : null,
        ];
    }
}
