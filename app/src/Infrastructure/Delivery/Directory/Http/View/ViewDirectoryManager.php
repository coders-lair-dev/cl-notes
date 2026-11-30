<?php

namespace App\Infrastructure\Delivery\Directory\Http\View;

use App\Application\Directory\ViewDirectoryUC;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;

final readonly class ViewDirectoryManager
{
    public function __construct(private ViewDirectoryUC $viewDirectoryUC)
    {
    }

    /**
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function getViewDirectoryData(string $path): array
    {
        $directoryData = $this->viewDirectoryUC->readDirectory($path);

        return [
            'path' => $path,
            'activePath' => $path,
            'breadcrumbs' => $this->buildBreadcrumbs($path),
            'entries' => $directoryData['entries'],
            'canDeleteEmptyDirectory' => $directoryData['canDeleteEmptyDirectory'],
            'tree' => $directoryData['tree'],
        ];
    }

    /**
     * @return array<int, array{name: string, path: string}>
     */
    private function buildBreadcrumbs(string $path): array
    {
        if ($path === '') {
            return [];
        }

        $segments = explode(DIRECTORY_SEPARATOR, $path);

        $breadcrumbs = [];
        $accumulator = '';

        foreach ($segments as $segment) {
            $accumulator = $accumulator === '' ? $segment : $accumulator . DIRECTORY_SEPARATOR . $segment;
            $breadcrumbs[] = ['name' => $segment, 'path' => $accumulator];
        }

        return $breadcrumbs;
    }
}
