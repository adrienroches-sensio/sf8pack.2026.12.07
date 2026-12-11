<?php

declare(strict_types=1);

namespace App\Security\Voter\Book;

use App\Book\Security\BookPermission;
use App\Entity\Book;
use App\Repository\LoanRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class AnActiveLoanCannotBeLoanedVoter implements VoterInterface
{
    public function __construct(
        private LoanRepository $loanRepository,
    ) {
    }

    public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
    {
        [$attribute] = $attributes;
        if ($attribute !== BookPermission::CAN_LOAN) {
            return self::ACCESS_ABSTAIN;
        }

        if (! $subject instanceof Book) {
            return self::ACCESS_ABSTAIN;
        }

        return $this->loanRepository->hasActiveForBook($subject) ? self::ACCESS_DENIED : self::ACCESS_ABSTAIN;
    }
}
