<?php

namespace App\Infrastructure\Delivery\Note\Http\Edit;

use App\Application\Note\EditNoteUC;
use App\Application\Note\ReadNoteUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Note\Http\Edit\Dto\EditNoteRequestDto;

final readonly class EditNoteManager
{
    public function __construct(
        private ReadNoteUC $readNoteUC,
        private EditNoteUC $editNoteUC,
        private CsrfChecker $csrfChecker
    ) {
    }

    /**
     * @return string|null Warning key if the file was saved but Git versioning failed.
     *
     * @throws InvalidCsrfTokenException
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function replace(string $path, EditNoteRequestDto $editNoteRequestDto): ?string
    {
        $this->csrfChecker->check(
            csrfTokenId: CsrfTokenId::noteReplace($path),
            token: $editNoteRequestDto->token
        );

        $result = $this->editNoteUC->edit($path, $editNoteRequestDto->content);

        return $result->gitFailed ? 'note.edit.git_failed' : null;
    }

    /**
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function edit(string $path): array
    {
        $noteData = $this->readNoteUC->read($path);

        return [
            'path' => $path,
            'activePath' => $path,
            'tree' => $noteData['tree'],
            'content' => $noteData['markdown'],
        ];
    }
}
