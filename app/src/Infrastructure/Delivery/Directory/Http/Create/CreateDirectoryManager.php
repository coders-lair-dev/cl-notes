<?php

namespace App\Infrastructure\Delivery\Directory\Http\Create;

use App\Application\Directory\CreateDirectoryUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Directory\Http\Create\Dto\CreateDirectoryRequestDto;

final readonly class CreateDirectoryManager
{
    public function __construct(
        private CreateDirectoryUC $createDirectoryUC,
        private CsrfChecker $csrfChecker,
    ) {
    }

    /**
     * @return array{activePath: string, parentPath: string, tree: NoteTreeNode[]}
     */
    public function createDirectoryFormRoot(): array
    {
        return [
            'activePath' => '',
            'parentPath' => '',
            'tree' => $this->createDirectoryUC->getRootTree(),
        ];
    }

    /**
     * @return array{activePath: string, parentPath: string, tree: NoteTreeNode[]}
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function createDirectoryForm(string $path): array
    {
        return [
            'activePath' => $path,
            'parentPath' => $path,
            'tree' => $this->createDirectoryUC->getPathTree($path),
        ];
    }

    /**
     * @return array{parameters: array{activePath: string, path: string}, warning: ?string}
     *
     * @throws InvalidCsrfTokenException
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function createDirectory(string $path, CreateDirectoryRequestDto $requestDto): array
    {
        $this->csrfChecker->check(CsrfTokenId::directoryCreate($path), $requestDto->token);

        $result = $this->createDirectoryUC->createDirectory($path, $requestDto->name);

        return [
            'parameters' => ['activePath' => $path, 'path' => $result->path],
            'warning' => $result->gitFailed ? 'directory.create.git_failed' : null,
        ];
    }
}
