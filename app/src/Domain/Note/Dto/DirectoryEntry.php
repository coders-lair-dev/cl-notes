<?php

declare(strict_types=1);

namespace App\Domain\Note\Dto;

/**
 * A flat directory listing entry with file metadata for display.
 */
final readonly class DirectoryEntry
{
    public function __construct(
        public string $name,
        public string $path,
        public bool $isDirectory,
        public int $sizeBytes,
        public \DateTimeImmutable $mtime,
    ) {}
}
