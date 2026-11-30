<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class DirectoryNotFoundException extends NotesException
{
    private const string MESSAGE = 'Directory not found: %s';

    public function __construct(public readonly string $path)
    {
        parent::__construct(
            message: sprintf(self::MESSAGE, $path)
        );
    }
}
