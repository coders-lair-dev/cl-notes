<?php

declare(strict_types=1);

namespace App\Application\Note;

use App\Domain\Note\Dto\NoteSearchMatch;
use App\Domain\Note\Service\NoteContentSearch;

final readonly class SearchNotesUC
{
    public const int MAX_QUERY_LENGTH = 200;

    public function __construct(private NoteContentSearch $noteContentSearch)
    {
    }

    /**
     * @return array{matches: list<NoteSearchMatch>, limited: bool, incomplete: bool}|false|null
     *         False for an invalid query, null for an empty query.
     */
    public function search(string $query): array|false|null
    {
        if (!mb_check_encoding($query, 'UTF-8')) {
            return false;
        }

        $query = mb_trim($query, encoding: 'UTF-8');
        if (mb_strlen($query, 'UTF-8') > self::MAX_QUERY_LENGTH) {
            return false;
        }

        return $query === '' ? null : $this->noteContentSearch->search($query);
    }
}
