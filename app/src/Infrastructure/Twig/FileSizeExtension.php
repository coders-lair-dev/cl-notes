<?php

namespace App\Infrastructure\Twig;

use App\Domain\Common\Services\FileSizeFormatter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class FileSizeExtension extends AbstractExtension
{
    public function __construct(
        private readonly FileSizeFormatter $formatter,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('format_size', $this->formatSize(...)),
        ];
    }

    public function formatSize(int $bytes): string
    {
        return $this->formatter->format($bytes);
    }
}
