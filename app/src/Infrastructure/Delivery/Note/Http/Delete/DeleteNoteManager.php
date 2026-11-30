<?php

namespace App\Infrastructure\Delivery\Note\Http\Delete;

use App\Application\Note\DeleteNoteUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Domain\Note\Exception\NoteDeleteConfirmationMismatchException;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Note\Http\Delete\Dto\DeleteNoteRequestDto;

final readonly class DeleteNoteManager
{
    public function __construct(
        private DeleteNoteUC $deleteNoteUC,
        private CsrfChecker $csrfChecker
    ) {
    }

    /**
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function getDeleteForm(string $path): array
    {
        $deletableData = $this->deleteNoteUC->getDeletableData($path);

        return [
            'activePath' => $path,
            'path' => $path,
            'currentName' => $deletableData['currentName'],
            'tree' => $deletableData['tree'],
        ];
    }

    /**
     * @return array{route: 'notes_index'|'directory_view', parameters: array{}|array{activePath: string, path: string}, warning: ?string}
     *
     * @throws InvalidCsrfTokenException
     * @throws NoteDeleteConfirmationMismatchException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function delete(
        string $path,
        DeleteNoteRequestDto $deleteNoteRequestDto
    ): array {
        $this->csrfChecker->check(
            csrfTokenId: CsrfTokenId::noteDelete($path),
            token: $deleteNoteRequestDto->token
        );

        $result = $this->deleteNoteUC->delete($path, $deleteNoteRequestDto->confirmation);
        $warning = $result->gitFailed ? 'note.delete.git_failed' : null;

        if ($result->path === '') {
            return ['route' => 'notes_index', 'parameters' => [], 'warning' => $warning];
        }

        return [
            'route' => 'directory_view',
            'parameters' => ['activePath' => $path, 'path' => $result->path],
            'warning' => $warning,
        ];
    }
}
