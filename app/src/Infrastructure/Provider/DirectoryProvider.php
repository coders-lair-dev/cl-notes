<?php

namespace App\Infrastructure\Provider;

use App\Domain\Note\Dto\DirectoryEntry;
use App\Domain\Note\Dto\NoteTreeNode;
use App\Domain\Note\Exception\DirectoryNotFoundException;
use App\Domain\Note\Exception\PathTraversalException;
use App\Domain\Note\Service\NotePathResolver;
use App\Domain\Note\Service\NotesPathSymlinkGuard;
use App\Domain\VO\NotesDirVO;
use Generator;

final readonly class DirectoryProvider
{
    private const int MAX_DEPTH = 10;
    private const int MODE_TYPE_MASK = 0170000;
    private const int MODE_DIRECTORY = 0040000;
    private const int MODE_REGULAR_FILE = 0100000;

    public function __construct(
        private NotesDirVO $notesDir,
        private NotePathResolver $notePathResolver,
        private NotesPathSymlinkGuard $symlinkGuard,
    ) {
    }

    /**
     * @param string $relativePath Directory path relative to the notes root. The empty string denotes the root.
     * @return NoteTreeNode[]
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function readDirectory(string $relativePath = ''): array
    {
        $absolutePath = $relativePath === ''
            ? $this->notesDir->value()
            : $this->resolveSafeDirectory($relativePath);

        return $this->scanDirectory($absolutePath, $relativePath, 0);
    }

    /**
     * Resolve an existing directory within the physical notes root, including the root itself.
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function resolveSafeDirectory(string $relativePath): string
    {
        $this->symlinkGuard->check($relativePath);

        $candidate = $this->notesDir->value() . DIRECTORY_SEPARATOR . $relativePath;
        $resolved = realpath($candidate);

        if ($resolved === false || !is_dir($resolved)) {
            throw new DirectoryNotFoundException($relativePath);
        }

        if (!str_starts_with($resolved, $this->notesDir->value() . DIRECTORY_SEPARATOR)
            && $resolved !== $this->notesDir->value()) {
            throw new PathTraversalException();
        }

        return $resolved;
    }

    /**
     * @return NoteTreeNode[]
     */
    private function scanDirectory(string $absolutePath, string $relativePath, int $depth): array
    {
        if ($depth > self::MAX_DEPTH) {
            return [];
        }

        $directories = [];
        $files = [];

        foreach (@scandir($absolutePath) ?: [] as $entry) {
            $entryAbsolute = $absolutePath . DIRECTORY_SEPARATOR . $entry;
            if ($this->shouldSkip($entry, $entryAbsolute)) {
                continue;
            }

            $entryRelative = $relativePath === '' ? $entry : $relativePath . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($entryAbsolute)) {
                $children = $this->scanDirectory($entryAbsolute, $entryRelative, $depth + 1);
                $directories[] = new NoteTreeNode(
                    name: $entry,
                    path: $entryRelative,
                    isDirectory: true,
                    children: $children,
                );
            } elseif ($this->notePathResolver->hasSupportedExtension($entry) && is_file($entryAbsolute)) {
                $files[] = new NoteTreeNode(
                    name: $entry,
                    path: $entryRelative,
                    isDirectory: false,
                );
            }
        }

        usort($directories, fn(NoteTreeNode $a, NoteTreeNode $b) => strnatcasecmp($a->name, $b->name));
        usort($files, fn(NoteTreeNode $a, NoteTreeNode $b) => strnatcasecmp($a->name, $b->name));

        return [...$directories, ...$files];
    }

    private function shouldSkip(string $entry, string $absolutePath): bool
    {
        return $this->isHidden($entry) || is_link($absolutePath);
    }

    private function isHidden(string $entry): bool
    {
        return str_starts_with($entry, '.');
    }

    /** @return Generator<int, string|null> Relative paths in SORT_STRING order. Yields null on a traversal error. */
    public function iterateNotePaths(): Generator
    {
        yield from $this->walkNotePaths('');
    }

    /** @return Generator<int, string|null> */
    private function walkNotePaths(string $relativePath): Generator
    {
        try {
            $absolutePath = $relativePath === ''
                ? $this->notesDir->value()
                : $this->resolveSafeDirectory($relativePath);
        } catch (DirectoryNotFoundException | PathTraversalException) {
            yield null;

            return;
        }

        $entries = @scandir($absolutePath, SCANDIR_SORT_NONE);
        if ($entries === false) {
            yield null;

            return;
        }

        $paths = [];
        foreach ($entries as $entry) {
            if ($this->isHidden($entry)) {
                continue;
            }

            $stat = @lstat($absolutePath . DIRECTORY_SEPARATOR . $entry);
            if ($stat === false) {
                yield null;
                continue;
            }

            $type = $stat['mode'] & self::MODE_TYPE_MASK;
            if ($type === self::MODE_DIRECTORY) {
                // Sort directories with a trailing slash so their notes are yielded in full path order.
                $paths[] = $entry . '/';
            } elseif ($type === self::MODE_REGULAR_FILE && $this->notePathResolver->hasSupportedExtension($entry)) {
                $paths[] = $entry;
            }
        }

        sort($paths, SORT_STRING);
        $prefix = $relativePath === '' ? '' : $relativePath . '/';
        foreach ($paths as $path) {
            if (str_ends_with($path, '/')) {
                yield from $this->walkNotePaths($prefix . substr($path, 0, -1));
            } else {
                yield $prefix . $path;
            }
        }
    }

    /**
     * @return string[] Sorted relative directory paths, including '' for the root.
     */
    public function getAllDirectoryPaths(): array
    {
        $paths = [''];
        $this->collectDirectories($this->notesDir->value(), '', $paths);
        sort($paths);
        return $paths;
    }

    private function collectDirectories(string $absolutePath, string $relativePath, array &$paths): void
    {
        foreach (scandir($absolutePath) ?: [] as $entry) {
            $entryAbsolute = $absolutePath . DIRECTORY_SEPARATOR . $entry;
            if ($this->shouldSkip($entry, $entryAbsolute)) {
                continue;
            }

            if (!is_dir($entryAbsolute)) {
                continue;
            }

            $entryRelative = $relativePath === ''
                ? $entry
                : $relativePath . DIRECTORY_SEPARATOR . $entry;
            $paths[] = $entryRelative;

            $this->collectDirectories($entryAbsolute, $entryRelative, $paths);
        }
    }

    /**
     * List immediate children with their size and modification time.
     *
     * @return DirectoryEntry[]
     *
     * @throws DirectoryNotFoundException
     * @throws PathTraversalException
     */
    public function readDirectoryWithMeta(string $relativePath = ''): array
    {
        $absolutePath = $relativePath === ''
            ? $this->notesDir->value()
            : $this->resolveSafeDirectory($relativePath);

        $directories = [];
        $files = [];

        foreach (scandir($absolutePath) ?: [] as $entry) {
            $entryAbsolute = $absolutePath . DIRECTORY_SEPARATOR . $entry;
            if ($this->shouldSkip($entry, $entryAbsolute)) {
                continue;
            }

            $entryRelative = $relativePath === ''
                ? $entry
                : $relativePath . DIRECTORY_SEPARATOR . $entry;

            $isDir = is_dir($entryAbsolute);
            if (!$isDir && (!$this->notePathResolver->hasSupportedExtension($entry) || !is_file($entryAbsolute))) {
                continue;
            }

            $size = $isDir ? 0 : (filesize($entryAbsolute) ?: 0);
            $mtime = (new \DateTimeImmutable())->setTimestamp(filemtime($entryAbsolute) ?: time());

            $node = new DirectoryEntry(
                name: $entry,
                path: $entryRelative,
                isDirectory: $isDir,
                sizeBytes: $size,
                mtime: $mtime,
            );

            if ($isDir) {
                $directories[] = $node;
            } else {
                $files[] = $node;
            }
        }

        usort($directories, fn(DirectoryEntry $a, DirectoryEntry $b) => strnatcasecmp($a->name, $b->name));
        usort($files, fn(DirectoryEntry $a, DirectoryEntry $b) => strnatcasecmp($a->name, $b->name));

        return [...$directories, ...$files];
    }
}
