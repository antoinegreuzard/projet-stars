<?php

namespace App\Actions\Stars;

use App\Enums\ActivityType;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Notifications\StarPublished;
use App\Notifications\StarReturned;

/**
 * What a change of status does, whether someone asked for it or its date has come. For the other actions only: they
 * lock the row and check the rights first.
 */
class ApplyStarStatus
{
    /**
     * To call in the transaction that locked the row. No planned date outlives a change of status.
     *
     * @param  int|null  $userId  Who made the decision
     */
    public function __invoke(Star $star, StarStatus $target, ?int $userId, ?string $comment = null, bool $asPlanned = false): void
    {
        $previous = $star->status;
        $plannedFor = $star->scheduled_for;

        $star->status = $target;
        $star->published_at = $target === StarStatus::Published ? now() : null;
        $star->scheduled_for = null;
        $star->scheduled_by = null;
        $star->save();
        $star->activities()->create([
            'user_id' => $userId,
            'type' => ActivityType::StatusChanged,
            'details' => [
                'from' => $previous->value,
                'to' => $target->value,
                ...($comment === null ? [] : ['comment' => $comment]),
                ...($plannedFor === null ? [] : [
                    'plan' => $asPlanned ? 'done' : 'cancelled',
                    'planned_for' => $plannedFor->toJSON(),
                ]),
            ],
        ]);
    }

    /**
     * To call once the transaction is over. The author is not told about their own decision.
     */
    public function tellAuthor(Star $star, ?int $userId, ?string $comment = null): void
    {
        if ($star->author === null || $star->author->id === $userId) {
            return;
        }

        match ($star->status) {
            StarStatus::Published => $star->author->notify(new StarPublished($star)),
            StarStatus::Draft => $star->author->notify(new StarReturned($star, $comment)),
            StarStatus::InReview => null,
        };
    }
}
