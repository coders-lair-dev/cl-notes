<?php

namespace App\Infrastructure\Delivery\Note\Http\Rename;

use App\Application\Note\RenameNoteUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Infrastructure\Delivery\Note\Http\Rename\Dto\RenameNoteRequestDto;

final readonly class RenameNoteManager
{
    public function __construct(
        private RenameNoteUC $renameNoteUC,
        private CsrfChecker $csrfChecker
    ) {
    }

    public function getRenamableFormData(string $path): array
    {
        $renamableData = $this->renameNoteUC->getRenamableData($path);

        return [
            'path' => $path,
            'activePath' => $path,
            'currentName' => $renamableData['currentName'],
            'tree' => $renamableData['tree'],
        ];
    }

    /**
     * @return array{parameters: array{activePath: string, path: string}, warning: ?string}
     *
     * @throws InvalidCsrfTokenException
     */
    public function rename(string $path, RenameNoteRequestDto $renameNoteRequestDto): array
    {
        $this->csrfChecker->check(
            csrfTokenId: CsrfTokenId::noteRename($path),
            token: $renameNoteRequestDto->token
        );

        $result = $this->renameNoteUC->rename($path, $renameNoteRequestDto->newName);

        return [
            'parameters' => ['activePath' => $path, 'path' => $result->path],
            'warning' => $result->gitFailed ? 'note.rename.git_failed' : null,
        ];
    }
}
