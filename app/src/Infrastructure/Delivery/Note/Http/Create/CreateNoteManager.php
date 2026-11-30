<?php

namespace App\Infrastructure\Delivery\Note\Http\Create;

use App\Application\Note\CreateNoteUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\FileAlreadyExistsException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Note\Http\Create\Dto\CreateNoteRequestDto;

final readonly class CreateNoteManager
{
    public function __construct(
        private CreateNoteUC $createNoteUC,
        private CsrfChecker $csrfChecker
    ) {
    }

    public function createFileFormRoot(): array
    {
        return [
            'directoryPath' => '',
            'tree' => $this->createNoteUC->getRootTree()
        ];
    }

    /**
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function createFileForm(string $path): array
    {
        $fullTree = $this->createNoteUC->getPathTree($path);

        return [
            'activePath' => $path,
            'directoryPath' => $path,
            'tree' => $fullTree,
        ];
    }

    /**
     * @return array{parameters: array{activePath: string, path: string}, warning: ?string}
     *
     * @throws InvalidCsrfTokenException
     * @throws FileAlreadyExistsException
     */
    public function createFile(string $path, CreateNoteRequestDto $createNoteRequestDto): array
    {
        $this->csrfChecker->check(
            csrfTokenId: CsrfTokenId::noteCreate($path),
            token: $createNoteRequestDto->token
        );

        $result = $this->createNoteUC->createNote(
            path: $path,
            name: $createNoteRequestDto->name,
        );

        return [
            'parameters' => ['activePath' => $path, 'path' => $result->path],
            'warning' => $result->gitFailed ? 'note.create.git_failed' : null,
        ];
    }
}
