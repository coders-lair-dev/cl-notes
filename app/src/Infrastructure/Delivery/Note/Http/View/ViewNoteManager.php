<?php

namespace App\Infrastructure\Delivery\Note\Http\View;

use App\Application\Note\ReadNoteUC;
use App\Domain\Note\Exception\NoteNotFoundException;
use App\Domain\Note\Exception\OnlyMdJsonFilesAllowedException;
use App\Domain\Note\Exception\PathTraversalException;
use League\CommonMark\Exception\CommonMarkException;

final readonly class ViewNoteManager
{
    public function __construct(private ReadNoteUC $readNoteUC)
    {
    }

    /**
     * @throws NoteNotFoundException
     * @throws OnlyMdJsonFilesAllowedException
     * @throws PathTraversalException
     */
    public function getViewNoteData(string $path): array
    {
        $noteData = $this->readNoteUC->read($path);

        return [
            'path' => $path,
            'activePath' => $path,
            'tree' => $noteData['tree'],
            'html' => $noteData['html'],
            'content' => $noteData['content'],
            'isMarkdown' => $noteData['isMarkdown'],
            'extension' => $noteData['extension'],
            'sizeFormatted' => $noteData['sizeFormatted'],
            'mtime' => $noteData['mtime'],
        ];
    }
}
