<?php

declare(strict_types=1);

namespace App\Search\Book;

use SortDirection;
use function mb_strtolower;

final class BookSearchSortable
{
    public SortDirection|null $direction = null;

    public function __construct(
        public BookSortableColumn|null $sort = null,
        string|null $direction = null,
    ) {
        if (null !== $direction) {
            $this->direction = mb_strtolower($direction) === 'asc' ? SortDirection::Ascending : SortDirection::Descending;
        }
    }
}
