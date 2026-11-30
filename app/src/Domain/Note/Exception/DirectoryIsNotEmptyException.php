<?php

namespace App\Domain\Note\Exception;

use App\Domain\Common\Exception\NotesException;

final class DirectoryIsNotEmptyException extends NotesException
{
    private const string MESSAGE = 'Directory is not empty: %s. Remove its contents (including hidden files) first.';

    public function __construct(public readonly string $path)
    {
        parent::__construct(sprintf(self::MESSAGE, $path));
    }
}
