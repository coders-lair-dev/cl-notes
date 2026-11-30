<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class PathTraversalException extends NotesException
{
    private const string MESSAGE = 'Path traversal attempt detected';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
