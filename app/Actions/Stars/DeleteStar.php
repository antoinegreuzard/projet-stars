<?php

namespace App\Actions\Stars;

use App\Models\Star;
use App\Models\User;
use App\Support\StarImages;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteStar
{
    public function __construct(private readonly StarImages $images) {}

    /**
     * The row is locked before the check: another request may have changed the status since it was loaded.
     *
     * @throws AuthorizationException
     */
    public function __invoke(User $user, Star $star): void
    {
        $image = DB::transaction(function () use ($user, $star): ?string {
            $star = Star::query()->lockForUpdate()->findOrFail($star->id);
            Gate::forUser($user)->authorize('delete', $star);
            $star->delete();

            return $star->image;
        });

        $this->images->delete($image);
    }
}
