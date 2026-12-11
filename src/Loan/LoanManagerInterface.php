<?php

declare(strict_types=1);

namespace App\Loan;

use App\Entity\Book;
use App\Entity\Loan;
use App\Entity\User;

interface LoanManagerInterface
{
    public function createLoan(User $user, Book $book): Loan;

    public function returnLoan(Loan $loan): void;
}
