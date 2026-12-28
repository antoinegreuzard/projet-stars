<?php

namespace App\Actions\Accounts;

use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;

class DisableTwoFactor
{
    public function __invoke(User $user): void
    {
        $user->clearTwoFactor()->save();

        $user->notify(new TwoFactorChanged(TwoFactorEvent::TurnedOff));
    }
}
