<?php

namespace App\Message;

/**
 * Pulls drops from deaddrops.com: only the new ones, or every drop to refresh their status.
 */
final readonly class SynchronizeDeaddrops
{
    public function __construct(public bool $onlyNew = true)
    {
    }
}
