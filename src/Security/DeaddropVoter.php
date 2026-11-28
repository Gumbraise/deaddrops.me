<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * What a visitor can do with drops. Anonymous visitors only see public information.
 *
 * @extends Voter<string, mixed>
 */
final class DeaddropVoter extends Voter
{
    /** Exact position, address, description, pictures and report history. */
    public const string VIEW_DETAILS = 'DEADDROP_VIEW_DETAILS';
    public const string CREATE = 'DEADDROP_CREATE';
    public const string REPORT = 'DEADDROP_REPORT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW_DETAILS, self::CREATE, self::REPORT], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!$token->getUser() instanceof User) {
            $vote?->addReason('You must be logged in.');

            return false;
        }

        return true;
    }
}
