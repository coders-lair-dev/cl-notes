<?php

namespace App\Infrastructure\Delivery\Directory\Http\Rename;

use App\Application\Directory\RenameDirectoryUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\CannotRenameRootDirectoryException;
use App\Domain\Note\Exception\DirectoryAlreadyExistsException;
use App\Domain\Note\Exception\DirectoryNameWithSlashesException;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Directory\Http\Rename\Dto\RenameDirectoryRequestDto;

final readonly class RenameDirectoryManager
{
    public function __construct(
        private RenameDirectoryUC $renameDirectoryUC,
        private CsrfChecker $csrfChecker,
    ) {
    }

    /**
     * @return array{path: string, activePath: string, currentName: string, tree: NoteTreeNode[]}
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getRenamableFormData(string $path): array
    {
        $renamableData = $this->renameDirectoryUC->getRenamableData($path);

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
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     * @throws InvalidCsrfTokenException
     * @throws CannotRenameRootDirectoryException
     * @throws DirectoryAlreadyExistsException
     * @throws DirectoryNameWithSlashesException
     */
    public function rename(string $path, RenameDirectoryRequestDto $requestDto): array
    {
        $this->csrfChecker->check(CsrfTokenId::directoryRename($path), $requestDto->token);

        $result = $this->renameDirectoryUC->rename($path, $requestDto->newName);

        return [
            'parameters' => ['activePath' => $path, 'path' => $result->path],
            'warning' => $result->gitFailed ? 'directory.rename.git_failed' : null,
        ];
    }
}
