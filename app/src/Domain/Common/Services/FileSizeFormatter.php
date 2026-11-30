<?php

namespace App\Domain\Common\Services;

final readonly class FileSizeFormatter
{
    public function format(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1024 * 1024) {
            return sprintf('%.1f KB', $bytes / 1024);
        }

        return sprintf('%.2f MB', $bytes / 1024 / 1024);
    }
}
