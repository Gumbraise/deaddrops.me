<?php

namespace App\Enum;

/**
 * Why a member reports a logbook entry to the moderators.
 */
enum FlagReason: string
{
    case Spam = 'spam';
    case Offensive = 'offensive';
    case Dangerous = 'dangerous';
    case PersonalInfo = 'personal_info';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Spam => 'Spam or advertising',
            self::Offensive => 'Hateful, harassing or sexual',
            self::Dangerous => 'Dangerous or illegal',
            self::PersonalInfo => 'Personal information',
            self::Other => 'Something else',
        };
    }
}
