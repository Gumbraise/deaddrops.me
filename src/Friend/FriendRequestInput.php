<?php

namespace App\Friend;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Who to add: a username, or a friend code (typed or scanned from a QR code).
 */
#[Assert\Expression('this.username or this.friendCode', message: 'Give a username or a friend code.')]
final class FriendRequestInput
{
    #[Assert\Length(max: 32)]
    public ?string $username = null;

    #[Assert\Length(max: 100)]
    public ?string $friendCode = null;
}
