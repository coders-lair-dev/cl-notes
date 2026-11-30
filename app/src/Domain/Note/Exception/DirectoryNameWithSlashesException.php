<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class DirectoryNameWithSlashesException extends NotesException
{
    private const string MESSAGE = 'Directory name must not contain slashes';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
