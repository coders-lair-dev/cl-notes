<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class NoteNotFoundException extends NotesException
{
    private const string MESSAGE = 'Note not found: %s';

    public function __construct(public readonly string $path)
    {
        parent::__construct(
            message: sprintf(self::MESSAGE, $path)
        );
    }
}
