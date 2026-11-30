<?php

namespace App\Infrastructure\Twig;

use App\Infrastructure\Persistence\Git\GitNotesRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class GitStatusExtension extends AbstractExtension
{
    public function __construct(
        private readonly GitNotesRepository $git,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('unpushed_count', $this->unpushedCount(...)),
        ];
    }

    /**
     * The template hides the indicator when the upstream count is unavailable (null).
     */
    public function unpushedCount(): ?int
    {
        return $this->git->unpushedCount();
    }
}
