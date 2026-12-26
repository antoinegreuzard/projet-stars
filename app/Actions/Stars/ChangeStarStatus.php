<?php

namespace App\Actions\Stars;

use App\Enums\ActivityType;
use App\Enums\StarStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Star;
use App\Models\User;
use App\Notifications\StarPublished;
use App\Notifications\StarReturned;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChangeStarStatus
{
    /**
     * The row is locked before the checks: another request may have changed the status since it was loaded.
     *
     * @throws AuthorizationException
     * @throws InvalidStatusTransition
     */
    public function __invoke(User $user, Star $star, StarStatus $target, ?string $comment = null): Star
    {
        $star = DB::transaction(function () use ($user, $star, $target, $comment): Star {
            $star = Star::query()->lockForUpdate()->findOrFail($star->id);
            Gate::forUser($user)->authorize('changeStatus', [$star, $target]);
            $previous = $star->status;

            if (! $previous->canBecome($target)) {
                throw new InvalidStatusTransition($previous, $target);
            }

            $star->status = $target;
            $star->published_at = $target === StarStatus::Published ? now() : null;
            $star->save();
            $star->activities()->create([
                'user_id' => $user->id,
                'type' => ActivityType::StatusChanged,
                'details' => [
                    'from' => $previous->value,
                    'to' => $target->value,
                    ...($comment === null ? [] : ['comment' => $comment]),
                ],
            ]);

            return $star;
        });

        if ($star->author?->isNot($user)) {
            match ($target) {
                StarStatus::Published => $star->author->notify(new StarPublished($star)),
                StarStatus::Draft => $star->author->notify(new StarReturned($star, $comment)),
                StarStatus::InReview => null,
            };
        }

        return $star;
    }
}
