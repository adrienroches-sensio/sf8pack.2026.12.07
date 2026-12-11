<?php

declare(strict_types=1);

namespace App\Loan;

use App\Entity\Book;
use App\Entity\Loan;
use App\Entity\User;
use Exception;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(id: LoanManagerInterface::class)]
final class NotPossibleLoanManager implements LoanManagerInterface
{
    public function createLoan(User $user, Book $book): Loan
    {
        throw new Exception('Not possible at the moment please check again in a few hours.');
    }

    public function returnLoan(Loan $loan): void
    {
        throw new Exception('Not possible at the moment please check again in a few hours.');
    }
}
