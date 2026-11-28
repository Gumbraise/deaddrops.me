<?php

namespace App\Enum;

/**
 * Whether a drop shows on the map. Imported drops and drops added on the website are published.
 */
enum DeaddropState: string
{
    /** Saved by its owner, never shown yet. */
    case Draft = 'draft';
    case Published = 'published';
    /** Hidden by its owner after being published. */
    case Unpublished = 'unpublished';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Unpublished => 'Unpublished',
        };
    }

    public function canBecome(self $state): bool
    {
        return match ($this) {
            self::Draft => self::Published === $state,
            self::Published => self::Unpublished === $state,
            self::Unpublished => self::Published === $state,
        };
    }
}
