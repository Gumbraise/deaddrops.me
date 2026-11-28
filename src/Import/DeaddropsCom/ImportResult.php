<?php

namespace App\Import\DeaddropsCom;

final class ImportResult
{
    public int $created = 0;
    public int $updated = 0;
    public int $skipped = 0;

    public function record(?string $outcome): void
    {
        match ($outcome) {
            'created' => ++$this->created,
            'updated' => ++$this->updated,
            default => ++$this->skipped,
        };
    }
}
