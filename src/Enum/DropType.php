<?php

namespace App\Enum;

enum DropType: string
{
    case Usb = 'usb';
    case Wireless = 'wireless';
    case Live = 'live';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Usb => 'USB drop',
            self::Wireless => 'Wireless drop',
            self::Live => 'Live drop',
            self::Other => 'Other',
        };
    }

    public static function fromDeaddropsComLabel(string $label): self
    {
        return match (mb_strtolower(trim($label))) {
            'usb drop' => self::Usb,
            'wireless drop' => self::Wireless,
            'live drop' => self::Live,
            default => self::Other,
        };
    }
}
