<?php

declare(strict_types=1);

namespace App\Search\Book;

final class BookSearchCriteria
{
    public function __construct(
        public string|null $q = null,
        public string|null $author = null,
        public string|null $genre = null,
        public bool|null $available = null,
    ) {
    }
}
