<?php

namespace App\Domain\Common\Exception;

final class InvalidNameException extends NotesException
{
    public const int EMPTY_NAME = 1;
    public const int CONTAINS_SLASHES = 2;
}
