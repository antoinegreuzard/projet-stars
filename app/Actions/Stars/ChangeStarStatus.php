<?php

namespace App\Actions\Stars;

use App\Enums\StarStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Exceptions\StarChanged;
use App\Models\Star;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChangeStarStatus
{
    public function __construct(private readonly ApplyStarStatus $apply) {}

    /**
     * The row is locked before the checks: another request may have changed the status since it was loaded.
     *
     * @throws AuthorizationException
     * @throws InvalidStatusTransition
     * @throws StarChanged
     */
    public function __invoke(User $user, Star $star, StarStatus $target, ?string $comment = null, ?Carbon $seen = null): Star
    {
        $star = DB::transaction(function () use ($user, $star, $target, $comment, $seen): Star {
            $star = Star::query()->lockForUpdate()->findOrFail($star->id);

            // Before the right to change it: the author loses that right when the profile is published, and has to be told.
            if (Gate::forUser($user)->allows('manage', $star)) {
                $star->ensureUnchangedSince($seen);
            }

            Gate::forUser($user)->authorize('changeStatus', [$star, $target]);

            if (! $star->status->canBecome($target)) {
                throw new InvalidStatusTransition($star->status, $target);
            }

            ($this->apply)($star, $target, $user->id, $comment);

            return $star;
        });

        $this->apply->tellAuthor($star, $user->id, $comment);

        return $star;
    }
}
