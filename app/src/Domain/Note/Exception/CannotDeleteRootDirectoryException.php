<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class CannotDeleteRootDirectoryException extends NotesException
{
    private const string MESSAGE = 'Cannot delete root directory';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
