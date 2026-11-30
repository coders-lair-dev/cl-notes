<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Note\Http\Search;

use App\Application\Note\SearchNotesUC;
use App\Application\Tree\FullTreeUC;

final readonly class SearchNotesManager
{
    public function __construct(
        private SearchNotesUC $searchNotesUC,
        private FullTreeUC $fullTreeUC,
    ) {
    }

    public function getSearchData(mixed $query): array
    {
        $results = is_string($query) ? $this->searchNotesUC->search($query) : false;

        return [
            'query' => is_string($query) && mb_check_encoding($query, 'UTF-8') ? $query : '',
            'invalidQuery' => $results === false,
            'maxQueryLength' => SearchNotesUC::MAX_QUERY_LENGTH,
            'results' => $results,
            'tree' => $this->fullTreeUC->getFullTree(),
        ];
    }
}
