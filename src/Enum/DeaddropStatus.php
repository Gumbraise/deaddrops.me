<?php

namespace App\Enum;

enum DeaddropStatus: string
{
    case Working = 'working';
    case Unconfirmed = 'unconfirmed';
    case Dead = 'dead';

    public function label(): string
    {
        return match ($this) {
            self::Working => 'Working',
            self::Unconfirmed => 'Unconfirmed',
            self::Dead => 'Dead',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Working => 'Someone confirmed this drop works.',
            self::Unconfirmed => 'Not confirmed recently, it may be broken.',
            self::Dead => 'Broken, stolen or gone.',
        };
    }

    /**
     * Maps the wording used by deaddrops.com to our statuses.
     */
    public static function fromDeaddropsComLabel(string $label): ?self
    {
        return match (mb_strtolower(trim($label))) {
            'working' => self::Working,
            'unconfirmed, may be broken' => self::Unconfirmed,
            'broken/dead/stolen/gone' => self::Dead,
            default => null,
        };
    }
}
