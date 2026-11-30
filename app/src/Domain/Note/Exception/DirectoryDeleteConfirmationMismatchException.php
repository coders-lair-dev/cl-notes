<?php

namespace App\Domain\Note\Exception;

final class DirectoryDeleteConfirmationMismatchException extends \InvalidArgumentException
{
    public function __construct(public readonly string $expectedName)
    {
        parent::__construct(sprintf('Confirmation does not match: expected "%s"', $expectedName));
    }
}
