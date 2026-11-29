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

    /**
     * The OpenID Connect issuer of its ID tokens, which also serves the discovery document.
     * For Facebook, the ID tokens of "Limited Login" (iOS).
     */
    public function issuer(): string
    {
        return match ($this) {
            self::Apple => 'https://appleid.apple.com',
            self::Google => 'https://accounts.google.com',
            self::Facebook => 'https://www.facebook.com',
        };
    }

    public static function fromIssuer(string $issuer): ?self
    {
        foreach (self::cases() as $provider) {
            if ($provider->issuer() === $issuer) {
                return $provider;
            }
        }

        return null;
    }
}
