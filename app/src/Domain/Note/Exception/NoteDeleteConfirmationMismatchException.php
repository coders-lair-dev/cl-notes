<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class NoteDeleteConfirmationMismatchException extends NotesException
{
    public function __construct(public readonly string $expectedName)
    {
        parent::__construct(sprintf(
            'Confirmation must exactly match the filename: "%s".',
            $expectedName,
        ));
    }
}
