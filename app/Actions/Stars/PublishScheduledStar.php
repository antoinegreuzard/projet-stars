<?php

namespace App\Actions\Stars;

use App\Enums\StarStatus;
use App\Models\Star;
use Illuminate\Support\Facades\DB;

class PublishScheduledStar
{
    public function __construct(private readonly ApplyStarStatus $apply) {}

    /**
     * The row is locked, then checked again: someone may have published, moved or cancelled it in the meantime.
     *
     * @return bool Whether this call published the profile
     */
    public function __invoke(Star $star): bool
    {
        $planner = null;
        $star = DB::transaction(function () use ($star, &$planner): ?Star {
            $star = Star::query()->lockForUpdate()->find($star->id);

            if ($star?->status !== StarStatus::InReview || $star->scheduled_for === null || $star->scheduled_for->isFuture()) {
                return null;
            }

            $planner = $star->scheduled_by;
            ($this->apply)($star, StarStatus::Published, $planner, asPlanned: true);

            return $star;
        });

        if ($star === null) {
            return false;
        }

        // The profile is public by now: an email that fails is reported, and must not pass for a failed publication.
        rescue(fn () => $this->apply->tellAuthor($star, $planner));

        return true;
    }
}
