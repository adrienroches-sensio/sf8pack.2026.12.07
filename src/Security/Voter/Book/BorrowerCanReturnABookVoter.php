<?php

declare(strict_types=1);

namespace App\Security\Voter\Book;

use App\Book\Security\BookPermission;
use App\Entity\Loan;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class BorrowerCanReturnABookVoter implements VoterInterface
{
    public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
    {
        [$attribute] = $attributes;
        if ($attribute !== BookPermission::CAN_RETURN) {
            return self::ACCESS_ABSTAIN;
        }

        if (! $subject instanceof Loan) {
            return self::ACCESS_ABSTAIN;
        }

        if (! $token->getUser() instanceof User) {
            return self::ACCESS_ABSTAIN;
        }

        return $token->getUser() === $subject->getUser() ? self::ACCESS_GRANTED : self::ACCESS_ABSTAIN;
    }
}
