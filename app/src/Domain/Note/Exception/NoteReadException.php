<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class NoteReadException extends NotesException
{
    private const string MESSAGE = 'Failed to read note: %s';

    public function __construct(public readonly string $path)
    {
        parent::__construct(message: sprintf(self::MESSAGE, $path));
    }
}
