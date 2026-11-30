<?php

namespace App\Application\Git;

use App\Domain\Note\Service\NotesTree;
use App\Infrastructure\Persistence\Git\GitNotesRepository;

final readonly class GitLogUC
{
    public function __construct(
        private GitNotesRepository $git,
        private NotesTree $notesTree,
    ) {
    }

    /**
     * @return array{
     *     commits: array<int, array{hash: string, date: string, subject: string}>,
     *     hasRemote: bool,
     *     unpushedCount: ?int,
     *     tree: array
     * }
     */
    public function getLog(int $limit = 50): array
    {
        return [
            'commits' => $this->git->getLog($limit),
            'hasRemote' => $this->git->hasRemote(),
            'unpushedCount' => $this->git->unpushedCount(),
            'tree' => $this->notesTree->getFullTree(),
        ];
    }
}
