<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class OnlyMdJsonFilesAllowedException extends NotesException
{
    private const string MESSAGE = 'Only .md and .json files are allowed';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
