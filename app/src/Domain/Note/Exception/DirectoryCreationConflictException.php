<?php

namespace App\Domain\Note\Exception;

final class DirectoryCreationConflictException extends \RuntimeException
{
    public function __construct(public readonly string $name)
    {
        parent::__construct(sprintf('Already exists: %s', $name));
    }
}
