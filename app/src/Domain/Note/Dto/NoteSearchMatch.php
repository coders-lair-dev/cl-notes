<?php

declare(strict_types=1);

namespace App\Domain\Note\Dto;

final readonly class NoteSearchMatch
{
    public function __construct(
        public string $path,
        public string $before,
        public string $match,
        public string $after,
        public int $line,
    ) {
    }
}
