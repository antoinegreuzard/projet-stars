<?php

namespace App\Actions\Accounts;

use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;
use App\Support\Authenticator;
use App\Support\RecoveryCodes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnableTwoFactor
{
    public function __construct(private readonly Authenticator $authenticator) {}

    /**
     * Turn it on, or replace the app, once a code proves that the app has the key. The date of confirmation ends the
     * other sessions, see EnsureSecondFactor.
     *
     * @return list<string>|null The recovery codes, or null if the code is wrong
     */
    public function __invoke(User $user, string $key, string $code): ?array
    {
        $step = $this->authenticator->stepOf($code, $key);

        if ($step === null) {
            return null;
        }

        $recoveryCodes = RecoveryCodes::generate();

        $event = DB::transaction(function () use ($user, $key, $step, $recoveryCodes): TwoFactorEvent {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $event = $user->hasTwoFactor() ? TwoFactorEvent::Replaced : TwoFactorEvent::TurnedOn;

            // Emptied first: saving compares the new key with the old one, which cannot be read if the application key
            // was lost.
            $user->clearTwoFactor()->save();
            $user->forceFill([
                'two_factor_secret' => $key,
                'two_factor_confirmed_at' => now(),
                'two_factor_last_step' => $step,
                'two_factor_recovery_codes' => array_map(RecoveryCodes::hash(...), $recoveryCodes),
                'remember_token' => Str::random(60),
            ])->save();

            if ($event === TwoFactorEvent::TurnedOn) {
                // The password alone was enough to get them.
                $user->tokens()->delete();
            }

            return $event;
        });

        $user->refresh()->notify(new TwoFactorChanged($event));

        return $recoveryCodes;
    }
}
