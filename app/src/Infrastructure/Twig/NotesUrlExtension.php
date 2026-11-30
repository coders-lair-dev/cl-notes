<?php

declare(strict_types=1);

namespace App\Infrastructure\Twig;

use App\Infrastructure\Routing\NotesUrlGenerator;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class NotesUrlExtension extends AbstractExtension
{
    public function __construct(private readonly NotesUrlGenerator $urls)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('notes_url', $this->urls->generate(...)),
            new TwigFunction('notes_url_or_null', $this->urls->tryGenerate(...)),
        ];
    }
}
