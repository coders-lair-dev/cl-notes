<?php

namespace App\Domain\Note\Service;

final readonly class DirectoryMarker
{
    public const string NAME = '.gitkeep';

    public function create(string $absolutePath): bool
    {
        // Check for dangling symlinks because fopen() in xb mode can create their targets.
        clearstatcache(true, $absolutePath);
        if (@lstat($absolutePath) !== false) {
            return false;
        }

        $file = @fopen($absolutePath, 'xb');

        return $file !== false && fclose($file);
    }

    public function isValid(string $absolutePath): bool
    {
        clearstatcache(true, $absolutePath);
        $stat = @lstat($absolutePath);

        return $stat !== false && ($stat['mode'] & 0170000) === 0100000 && $stat['size'] === 0;
    }
}
