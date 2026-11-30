<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class DirectoryAlreadyExistsException extends NotesException
{
    private const string MESSAGE = 'Directory already exists: %s';

    public function __construct(public readonly string $name)
    {
        parent::__construct(sprintf(self::MESSAGE, $name));
    }
}
