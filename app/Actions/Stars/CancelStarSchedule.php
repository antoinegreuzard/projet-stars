<?php

namespace App\Actions\Stars;

use App\Enums\ActivityType;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CancelStarSchedule
{
    /**
     * The profile stays in review.
     *
     * @return bool Whether there was still a date to cancel
     *
     * @throws AuthorizationException
     */
    public function __invoke(User $user, Star $star): bool
    {
        return DB::transaction(function () use ($user, $star): bool {
            $star = Star::query()->lockForUpdate()->findOrFail($star->id);
            Gate::forUser($user)->authorize('changeStatus', [$star, StarStatus::Published]);
            $plannedFor = $star->scheduled_for;

            if ($plannedFor === null) {
                return false;
            }

            $star->scheduled_for = null;
            $star->scheduled_by = null;
            $star->save();
            $star->activities()->create([
                'user_id' => $user->id,
                'type' => ActivityType::ScheduleCancelled,
                'details' => ['planned_for' => $plannedFor->toJSON()],
            ]);

            return true;
        });
    }
}
