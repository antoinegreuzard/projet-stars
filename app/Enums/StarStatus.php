<?php

namespace App\Enums;

enum StarStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';

    /**
     * The editorial workflow: contributors submit drafts, editors publish them.
     */
    public function canBecome(self $target): bool
    {
        return in_array($target, match ($this) {
            self::Draft => [self::InReview, self::Published],
            self::InReview => [self::Draft, self::Published],
            self::Published => [self::Draft],
        }, true);
    }
}
