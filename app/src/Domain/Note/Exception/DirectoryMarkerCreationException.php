<?php

namespace App\Domain\Note\Exception;

final class DirectoryMarkerCreationException extends \RuntimeException
{
    public function __construct(string $message, public readonly bool $directoryMayRemain)
    {
        parent::__construct($message);
    }
}
