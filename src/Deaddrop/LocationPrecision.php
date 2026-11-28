<?php

namespace App\Deaddrop;

/**
 * Anonymous visitors only get an approximate position (about 1 km), members get the exact one.
 */
final class LocationPrecision
{
    public const int PUBLIC_DECIMALS = 2;

    public static function approximate(float $coordinate): float
    {
        return round($coordinate, self::PUBLIC_DECIMALS);
    }
}
