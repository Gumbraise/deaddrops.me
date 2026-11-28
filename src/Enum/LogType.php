<?php

namespace App\Enum;

/**
 * What a visitor did at a drop, written in its logbook.
 */
enum LogType: string
{
    case Found = 'found';
    case NotFound = 'not_found';
    case Dead = 'dead';
    case Note = 'note';
    case Added = 'added';

    public function label(): string
    {
        return match ($this) {
            self::Found => 'Found it',
            self::NotFound => 'Couldn\'t find it',
            self::Dead => 'It\'s dead',
            self::Note => 'Note',
            self::Added => 'Added the drop',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Found => 'It works, I plugged in.',
            self::NotFound => 'I looked but did not find it.',
            self::Dead => 'Broken, stolen or gone.',
            self::Note => 'Just a message, the status stays.',
            self::Added => 'The drop was added to the map.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Found => 'lucide:circle-check',
            self::NotFound => 'lucide:circle-help',
            self::Dead => 'lucide:circle-x',
            self::Note => 'lucide:message-circle',
            self::Added => 'lucide:map-pin-plus',
        };
    }

    /**
     * The status this entry gives to the drop, or null when it leaves the status as it is.
     */
    public function status(): ?DeaddropStatus
    {
        return match ($this) {
            self::Found, self::Added => DeaddropStatus::Working,
            self::NotFound => DeaddropStatus::Unconfirmed,
            self::Dead => DeaddropStatus::Dead,
            self::Note => null,
        };
    }

    /**
     * The entries a visitor can write. "Added" is written when the drop is created.
     *
     * @return list<self>
     */
    public static function writable(): array
    {
        return [self::Found, self::NotFound, self::Dead, self::Note];
    }
}
