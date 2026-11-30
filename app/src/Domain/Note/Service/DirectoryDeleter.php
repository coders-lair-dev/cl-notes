<?php

namespace App\Domain\Note\Service;

use App\Domain\Note\Exception\CannotDeleteRootDirectoryException;
use App\Domain\Note\Exception\DirectoryIsNotEmptyException;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\VO\NotesDirVO;
use App\Infrastructure\Provider\DirectoryProvider;
use Psr\Log\LoggerInterface;

final readonly class DirectoryDeleter
{
    public function __construct(
        private DirectoryProvider $directoryProvider,
        private NotesDirVO $notesDir,
        private DirectoryMarker $marker,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function canDelete(string $relativePath): bool
    {
        try {
            $this->inspect($relativePath);

            return true;
        } catch (CannotDeleteRootDirectoryException | DirectoryIsNotEmptyException) {
            return false;
        }
    }

    /**
     * A directory with only a valid .gitkeep is also considered empty.
     *
     * @return string Parent path relative to the notes root. The empty string denotes the root.
     *
     * @throws CannotDeleteRootDirectoryException
     * @throws DirectoryIsNotEmptyException
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function delete(string $relativePath): string
    {
        [$absolutePath, $markerPath] = $this->inspect($relativePath);

        $directoryStat = null;
        if ($markerPath !== null) {
            $directoryStat = @lstat($absolutePath);
            if ($directoryStat === false || !@unlink($markerPath)) {
                throw new \RuntimeException(sprintf('Failed to remove .gitkeep from directory: %s', $relativePath));
            }
        }

        if (!@rmdir($absolutePath)) {
            $message = sprintf('Failed to delete directory: %s', $relativePath);
            if ($markerPath !== null && $directoryStat !== null
                && !$this->restoreMarker($relativePath, $absolutePath, $markerPath, $directoryStat)
            ) {
                $message .= '. Failed to restore .gitkeep.';
            }

            throw new \RuntimeException($message);
        }

        $parent = dirname($relativePath);

        return $parent === '.' ? '' : $parent;
    }

    /** @return array{string, ?string} Physical directory path and the marker path if the marker must be removed. */
    private function inspect(string $relativePath): array
    {
        if ($relativePath === '') {
            throw new CannotDeleteRootDirectoryException();
        }

        $absolutePath = $this->directoryProvider->resolveSafeDirectory($relativePath);

        if ($absolutePath === $this->notesDir->value()) {
            throw new CannotDeleteRootDirectoryException();
        }

        $entries = @scandir($absolutePath, SCANDIR_SORT_NONE);
        if ($entries !== false) {
            $contents = array_values(array_diff($entries, ['.', '..']));
            if ($contents === []) {
                return [$absolutePath, null];
            }

            $markerPath = $absolutePath . DIRECTORY_SEPARATOR . DirectoryMarker::NAME;
            if ($contents === [DirectoryMarker::NAME] && $this->marker->isValid($markerPath)) {
                return [$absolutePath, $markerPath];
            }
        }

        throw new DirectoryIsNotEmptyException($relativePath);
    }

    /** @param array{dev: int, ino: int} $directoryStat */
    private function restoreMarker(
        string $relativePath,
        string $absolutePath,
        string $markerPath,
        array $directoryStat,
    ): bool {
        try {
            $resolved = $this->directoryProvider->resolveSafeDirectory($relativePath);
            $currentStat = @lstat($resolved);
            if ($resolved !== $absolutePath || $currentStat === false
                || $currentStat['dev'] !== $directoryStat['dev'] || $currentStat['ino'] !== $directoryStat['ino']
            ) {
                throw new \RuntimeException('Directory identity changed.');
            }

            if ($this->marker->create($markerPath)) {
                return true;
            }

            throw new \RuntimeException('Could not exclusively create the empty marker.');
        } catch (\Exception $e) {
            try {
                $this->logger->error('Could not restore .gitkeep after failed directory deletion for {path}.', [
                    'path' => $relativePath,
                    'exception' => $e,
                ]);
            } catch (\Throwable) {
                // Preserve the directory deletion error if logging fails.
            }
        }

        return false;
    }
}
