<?php

namespace App\Actions\Stars;

use App\Enums\ActivityType;
use App\Enums\StarStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Star;
use App\Models\User;
use App\Notifications\StarPublished;
use Illuminate\Support\Facades\DB;

class ChangeStarStatus
{
    /**
     * @throws InvalidStatusTransition
     */
    public function __invoke(User $user, Star $star, StarStatus $target): Star
    {
        $previous = $star->status;

        if (! $previous->canBecome($target)) {
            throw new InvalidStatusTransition($previous, $target);
        }

        DB::transaction(function () use ($user, $star, $previous, $target): void {
            $star->status = $target;
            $star->published_at = $target === StarStatus::Published ? now() : null;
            $star->save();
            $star->activities()->create([
                'user_id' => $user->id,
                'type' => ActivityType::StatusChanged,
                'details' => ['from' => $previous->value, 'to' => $target->value],
            ]);
        });

        if ($target === StarStatus::Published && $star->author?->isNot($user)) {
            $star->author->notify(new StarPublished($star));
        }

        return $star;
    }
}
