<?php

namespace App\Infrastructure\Delivery\Note\Http\ViewSource;

use App\Application\Note\ReadNoteUC;
use League\CommonMark\Exception\CommonMarkException;

final readonly class ViewSourceNoteManager
{
    public function __construct(private ReadNoteUC $readNoteUC)
    {
    }

    /**
     * @throws \DateMalformedStringException
     * @throws CommonMarkException
     */
    public function getNoteData(string $path):array
    {
        $noteData = $this->readNoteUC->read($path);

        return [
            'path' => $path,
            'activePath' => $path,
            'tree' => $noteData['tree'],
            'content' => $noteData['markdown']
        ];
    }
}
