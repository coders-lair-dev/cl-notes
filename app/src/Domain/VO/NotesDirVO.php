<?php

namespace App\Domain\VO;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class NotesDirVO
{
    private string $notesDir;

    public function __construct(
        #[Autowire(env: 'NOTES_DIR')]
        string $notesDir,
    ) {
        // Resolve the configured root once so containment checks use its physical path.
        $resolved = realpath($notesDir);
        if ($resolved === false) {
            throw new \RuntimeException(sprintf('Notes directory does not exist: %s', $notesDir));
        }

        $this->notesDir = $resolved;
    }

    public function value(): string
    {
        return $this->notesDir;
    }
}
