<?php

declare(strict_types=1);

namespace App\Domain\Note\Service;

use App\Domain\Common\Exception\NotesException;
use App\Domain\Note\Dto\NoteSearchMatch;
use App\Infrastructure\Provider\DirectoryProvider;

final readonly class NoteContentSearch
{
    private const int RESULT_LIMIT = 100;
    private const int CHUNK_BYTES = 65536;
    private const int CONTEXT_CHARS = 40;

    public function __construct(
        private DirectoryProvider $directoryProvider,
        private NotePathResolver $notePathResolver,
    ) {
    }

    /** @return array{matches: list<NoteSearchMatch>, limited: bool, incomplete: bool} */
    public function search(string $query): array
    {
        // PCRE compares a quoted literal and returns the exact byte span in the original UTF-8.
        $pattern = '~' . preg_quote($query, '~') . '~iu';
        $overlapChars = mb_strlen($query, 'UTF-8') - 1 + self::CONTEXT_CHARS;
        $matches = [];
        $limited = false;
        $incomplete = false;

        foreach ($this->directoryProvider->iterateNotePaths() as $path) {
            $match = $path === null ? false : $this->searchFile($path, $pattern, $overlapChars);
            if ($match === false) {
                $incomplete = true;
            } elseif ($match !== null) {
                if (count($matches) === self::RESULT_LIMIT) {
                    $limited = true;
                    break;
                }

                $matches[] = $match;
            }
        }

        return ['matches' => $matches, 'limited' => $limited, 'incomplete' => $incomplete];
    }

    private function searchFile(string $path, string $pattern, int $overlapChars): NoteSearchMatch|false|null
    {
        try {
            $absolutePath = $this->notePathResolver->resolveSafe($path);
        } catch (NotesException) {
            return false;
        }

        $file = @fopen($absolutePath, 'rb');
        if ($file === false) {
            return false;
        }

        try {
            return $this->firstMatch($file, $path, $pattern, $overlapChars);
        } finally {
            fclose($file);
        }
    }

    /** @param resource $file */
    private function firstMatch($file, string $path, string $pattern, int $overlapChars): NoteSearchMatch|false|null
    {
        $buffer = '';
        $tail = '';
        $line = 1;
        $discardedText = false;

        do {
            $bytes = @fread($file, self::CHUNK_BYTES);
            if ($bytes === false || ($bytes === '' && !feof($file))) {
                return false;
            }

            $chunk = $tail . $bytes;
            $tail = '';
            // A read can split a UTF-8 character. Carry at most three bytes into the next read.
            if (!mb_check_encoding($chunk, 'UTF-8')) {
                if (feof($file)) {
                    return false;
                }
                for ($length = 1; $length <= 3 && $length <= strlen($chunk); ++$length) {
                    $prefix = substr($chunk, 0, -$length);
                    if (mb_check_encoding($prefix, 'UTF-8')) {
                        $tail = substr($chunk, -$length);
                        $chunk = $prefix;
                        break;
                    }
                }
                if ($tail === '') {
                    return false;
                }
            }

            $buffer .= $chunk;
            $found = preg_match($pattern, $buffer, $groups, PREG_OFFSET_CAPTURE);
            if ($found === false) {
                return false;
            }
            if ($found === 1) {
                [$text, $offset] = $groups[0];
                $end = $offset + strlen($text);
                // Read ahead if the buffer might not contain the full right context.
                if (feof($file) || strlen($buffer) - $end > self::CONTEXT_CHARS * 4) {
                    $left = substr($buffer, 0, $offset);
                    $right = substr($buffer, $end);
                    $before = mb_substr($left, -self::CONTEXT_CHARS, null, 'UTF-8');
                    $after = mb_substr($right, 0, self::CONTEXT_CHARS, 'UTF-8');

                    return new NoteSearchMatch(
                        $path,
                        ($discardedText || $before !== $left ? '…' : '') . $before,
                        $text,
                        $after . ($after !== $right || !feof($file) ? '…' : ''),
                        $line + substr_count($left, "\n"),
                    );
                }

                continue;
            }

            // Keep enough text for a match spanning reads and for its left context.
            $overlap = mb_substr($buffer, -$overlapChars, null, 'UTF-8');
            $removedBytes = strlen($buffer) - strlen($overlap);
            if ($removedBytes > 0) {
                $line += substr_count($buffer, "\n", 0, $removedBytes);
                $discardedText = true;
                $buffer = $overlap;
            }
        } while (!feof($file));

        return null;
    }
}
