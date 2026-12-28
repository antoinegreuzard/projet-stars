<?php

namespace App\Actions\Accounts;

use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;
use Illuminate\Auth\Access\AuthorizationException;

class DisableTwoFactor
{
    /**
     * @throws AuthorizationException
     */
    public function __invoke(User $user): void
    {
        if ($user->hasEditorRole()) {
            throw new AuthorizationException('An editor cannot turn off two-factor authentication.');
        }

        $user->clearTwoFactor()->save();

        $user->notify(new TwoFactorChanged(TwoFactorEvent::TurnedOff));
    }
}
