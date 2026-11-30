<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class NoteFormatChangeException extends NotesException
{
    public function __construct()
    {
        parent::__construct('Renaming a note cannot change its format. Keep or omit the original extension.');
    }
}
