<?php

namespace App\Infrastructure\Delivery\Directory\Http\Delete;

use App\Application\Directory\DeleteDirectoryUC;
use App\Domain\Common\CSRF\CsrfTokenId;
use App\Domain\Common\Exception\InvalidCsrfTokenException;
use App\Domain\Common\Services\CsrfChecker;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Infrastructure\Delivery\Directory\Http\Delete\Dto\DeleteDirectoryRequestDto;

final readonly class DeleteDirectoryManager
{
    public function __construct(
        private DeleteDirectoryUC $deleteDirectoryUC,
        private CsrfChecker $csrfChecker,
    ) {
    }

    /**
     * @return array{path: string, activePath: string, currentName: string, canDelete: bool, tree: NoteTreeNode[]}
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getDeleteForm(string $path): array
    {
        $deletableData = $this->deleteDirectoryUC->getDeletableData($path);

        return [
            'path' => $path,
            'activePath' => $path,
            'currentName' => $deletableData['currentName'],
            'canDelete' => $deletableData['canDelete'],
            'tree' => $deletableData['tree'],
        ];
    }

    /**
     * @return array{route: 'notes_index'|'directory_view', parameters: array{}|array{activePath: string, path: string}, warning: ?string}
     *
     * @throws InvalidCsrfTokenException
     */
    public function delete(string $path, DeleteDirectoryRequestDto $requestDto): array
    {
        $this->csrfChecker->check(CsrfTokenId::directoryDelete($path), $requestDto->token);

        $result = $this->deleteDirectoryUC->delete($path, $requestDto->confirmation);
        $warning = $result->gitFailed ? 'directory.delete.git_failed' : null;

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
