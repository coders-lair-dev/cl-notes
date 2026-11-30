<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class InvalidMoveTargetException extends NotesException
{
    public function __construct(?PathTraversalException $previous = null)
    {
        $message = $previous === null ? 'Invalid move destination' : 'Invalid move destination: ' . $previous->getMessage();
        parent::__construct($message, previous: $previous);
    }
}
