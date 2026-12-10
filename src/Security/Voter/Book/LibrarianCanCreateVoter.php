<?php

declare(strict_types=1);

namespace App\Security\Voter\Book;

use App\Book\Security\BookPermission;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\CacheableVoterInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class LibrarianCanCreateVoter implements VoterInterface, CacheableVoterInterface
{
    public function __construct(
        private AccessDecisionManagerInterface $accessDecisionManager,
    ) {
    }

    public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
    {
        [$attribute] = $attributes;
        if ($attribute !== BookPermission::CREATE) {
            return self::ACCESS_ABSTAIN;
        }

        return $this->accessDecisionManager->decide($token, ['ROLE_LIBRARIAN']) ? self::ACCESS_GRANTED : self::ACCESS_ABSTAIN;
    }

    public function supportsAttribute(string $attribute): bool
    {
        return $attribute === BookPermission::CREATE;
    }

    public function supportsType(string $subjectType): bool
    {
        return true;
    }
}
