<?php

namespace App\Application\Tree;

use App\Domain\Note\Service\NotesTree;

final readonly class FullTreeUC
{
    public function __construct(private NotesTree $notesTree)
    {
    }

    public function getFullTree(): array
    {
        return $this->notesTree->getFullTree();
    }
}
