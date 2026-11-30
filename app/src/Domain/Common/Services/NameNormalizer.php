<?php

namespace App\Domain\Common\Services;

class NameNormalizer
{
    /**
     * Replace Unicode whitespace runs with underscores and trim leading and trailing underscores.
     */
    public function normalize(string $name): string{
        $name = preg_replace('/\s+/u', '_', $name);

        return trim($name, '_');
    }
}
