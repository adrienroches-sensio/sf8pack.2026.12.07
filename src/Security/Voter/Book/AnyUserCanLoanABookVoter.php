<?php

declare(strict_types=1);

namespace App\Security\Voter\Book;

use App\Book\Security\BookPermission;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

#[AsTaggedItem(priority: -10)]
final class AnyUserCanLoanABookVoter implements VoterInterface
{
    public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
    {
        [$attribute] = $attributes;
        if ($attribute !== BookPermission::CAN_LOAN) {
            return self::ACCESS_ABSTAIN;
        }

        if (! $token->getUser() instanceof User) {
            return self::ACCESS_ABSTAIN;
        }

        return self::ACCESS_GRANTED;
    }
}
