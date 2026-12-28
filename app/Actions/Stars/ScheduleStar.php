<?php

namespace App\Actions\Stars;

use App\Enums\ActivityType;
use App\Enums\StarStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\StarChanged;
use App\Models\Star;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ScheduleStar
{
    public function __construct(private readonly ApplyStarStatus $apply) {}

    /**
     * Choosing a date is deciding to publish, so it takes the same right. Nobody checks it again when the date comes.
     *
     * @throws AuthorizationException
     * @throws InvalidStatusTransition
     * @throws StarChanged
     */
    public function __invoke(User $user, Star $star, Carbon $date, ?string $seen = null): Star
    {
        return DB::transaction(function () use ($user, $star, $date, $seen): Star {
            $star = Star::query()->lockForUpdate()->findOrFail($star->id);
            Gate::forUser($user)->authorize('changeStatus', [$star, StarStatus::Published]);
            $star->ensureUnchangedSince($seen);

            if (! $star->status->canBecome(StarStatus::Published)) {
                throw new InvalidStatusTransition($star->status, StarStatus::Published);
            }

            // In review, the author can no longer change the text unseen.
            if ($star->status === StarStatus::Draft) {
                ($this->apply)($star, StarStatus::InReview, $user->id);
            }

            $previous = $star->scheduled_for;

            if ($previous?->equalTo($date)) {
                return $star;
            }

            $star->scheduled_for = $date;
            $star->scheduled_by = $user->id;
            $star->save();
            $star->activities()->create([
                'user_id' => $user->id,
                'type' => $previous === null ? ActivityType::Scheduled : ActivityType::Rescheduled,
                'details' => ['planned_for' => $date->toJSON()],
            ]);

            return $star;
        });
    }
}
