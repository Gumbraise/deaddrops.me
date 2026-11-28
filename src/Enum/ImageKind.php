<?php

namespace App\Enum;

enum ImageKind: string
{
    case Overview = 'overview';
    case MediumDistance = 'medium_distance';
    case Closeup = 'closeup';

    public function label(): string
    {
        return match ($this) {
            self::Overview => 'Overview',
            self::MediumDistance => 'Medium distance',
            self::Closeup => 'Close-up',
        };
    }

    public static function fromDeaddropsComLabel(string $label): ?self
    {
        return match (mb_strtolower(trim($label))) {
            'overview' => self::Overview,
            'medium distance' => self::MediumDistance,
            'closeup', 'close-up' => self::Closeup,
            default => null,
        };
    }
}
