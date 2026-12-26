<?php

namespace App\Policies;

use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class StarPolicy
{
    public function view(?User $user, Star $star): Response
    {
        if ($star->status === StarStatus::Published
            || ($user !== null && $this->manage($user, $star))) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Open the profile in the dashboard, even when it can no longer be edited.
     */
    public function manage(User $user, Star $star): bool
    {
        return $user->isEditor() || $this->owns($user, $star);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Star $star): bool
    {
        return $user->isEditor() || ($this->owns($user, $star) && $star->status === StarStatus::Draft);
    }

    public function delete(User $user, Star $star): bool
    {
        return $this->update($user, $star);
    }

    /**
     * Contributors move their own profile between draft and review. Publishing and unpublishing is for editors.
     */
    public function changeStatus(User $user, Star $star, StarStatus $target): bool
    {
        return $user->isEditor() || (
            $this->owns($user, $star)
            && $star->status !== StarStatus::Published
            && $target !== StarStatus::Published
        );
    }

    private function owns(User $user, Star $star): bool
    {
        return $star->user_id === $user->id;
    }
}
