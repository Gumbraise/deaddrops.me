<?php

namespace App\Auth\Social;

enum SocialProvider: string
{
    case Apple = 'apple';
    case Google = 'google';
    case Facebook = 'facebook';

    public function label(): string
    {
        return match ($this) {
            self::Apple => 'Apple',
            self::Google => 'Google',
            self::Facebook => 'Facebook',
        };
    }
}
