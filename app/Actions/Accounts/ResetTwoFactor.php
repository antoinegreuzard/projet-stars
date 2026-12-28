<?php

namespace App\Actions\Accounts;

use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetTwoFactor
{
    /**
     * For someone who lost their phone and their recovery codes. The password may be known to someone else, so it stops
     * working too, which also ends the sessions.
     */
    public function __invoke(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->clearTwoFactor()->forceFill([
                'password' => Str::random(60),
                'remember_token' => Str::random(60),
            ])->save();

            $user->tokens()->delete();
        });

        $user->notify(new TwoFactorChanged(TwoFactorEvent::Reset));

        // An earlier link would delay the new one, and may be in the wrong hands.
        Password::deleteToken($user);
        Password::sendResetLink(['email' => $user->email]);
    }
}
