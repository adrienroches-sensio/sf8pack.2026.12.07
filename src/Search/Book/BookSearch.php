<?php

declare(strict_types=1);

namespace App\Search\Book;

final class BookSearch
{
    public function __construct(
        public BookSearchCriteria $criteria,
        public BookSearchSortable $sort,
    ) {
    }
}
