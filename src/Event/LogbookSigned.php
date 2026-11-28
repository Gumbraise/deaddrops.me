<?php

namespace App\Event;

use App\Entity\DeaddropReport;

/**
 * Dispatched once a visitor's entry is saved in the logbook of a drop.
 */
final readonly class LogbookSigned
{
    public function __construct(
        public DeaddropReport $entry,
    ) {
    }
}
