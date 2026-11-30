<?php

declare(strict_types=1);

namespace App\Domain\Note\Dto;

final readonly class NoteTreeNode
{
    /**
     * @param NoteTreeNode[] $children
     */
    public function __construct(
        public string $name,
        public string $path,
        public bool $isDirectory,
        public array $children = [],
    ) {}
}
