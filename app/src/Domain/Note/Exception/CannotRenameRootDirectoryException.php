<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class CannotRenameRootDirectoryException extends NotesException
{
    private const string MESSAGE = 'Cannot rename root directory';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
