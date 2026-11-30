<?php

namespace App\Domain\Common\Services;

use App\Domain\Common\Exception\InvalidNameException;

final readonly class NameValidator
{
    /**
     * @throws InvalidNameException
     */
    public function validate(string $name): void
    {
        if ($name === '') {
            throw new InvalidNameException('Name must not be empty', InvalidNameException::EMPTY_NAME);
        }

        // Require a single path component so the name cannot select another directory.
        if (str_contains($name, DIRECTORY_SEPARATOR) || str_contains($name, '\\')) {
            throw new InvalidNameException('New name must not contain slashes', InvalidNameException::CONTAINS_SLASHES);
        }

        // Reject dot-prefixed names, including hidden entries and the special components "." and "..".
        if (str_starts_with($name, '.')) {
            throw new InvalidNameException('Invalid name');
        }
    }
}
