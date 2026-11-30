<?php

namespace App\Application;

final readonly class FileOperationResult
{
    /** @param string|null $path New path, or the parent path after deletion, when the caller needs it. */
    public function __construct(
        public ?string $path = null,
        public bool $gitFailed = false,
    ) {
    }
}
