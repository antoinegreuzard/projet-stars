<?php

namespace App\Actions\Accounts;

use App\Enums\SecondFactorResult;
use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;
use App\Support\Authenticator;
use App\Support\RecoveryCodes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The only place that checks a code, for the site and the API. An accepted code is used up.
 */
class VerifySecondFactor
{
    public const int MAX_FAILURES = 5;

    public const int BLOCK_IN_SECONDS = 900;

    public function __construct(private readonly Authenticator $authenticator) {}

    public function __invoke(User $user, string $code, bool $acceptRecoveryCode = true): SecondFactorResult
    {
        // The row is locked so that requests sent together can neither use a code twice nor go over the limit. A wrong
        // code is not an exception: it would undo the count, which may be in the same database.
        return DB::transaction(function () use ($user, $code, $acceptRecoveryCode): SecondFactorResult {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($this->availableIn($user) > 0) {
                return SecondFactorResult::Blocked;
            }

            if ($this->useAppCode($user, $code) || ($acceptRecoveryCode && $this->useRecoveryCode($user, $code))) {
                return SecondFactorResult::Accepted;
            }

            // A success does not reset the count: each sign-in of the owner would give more tries to someone else.
            if (RateLimiter::hit($this->key($user), self::BLOCK_IN_SECONDS) === self::MAX_FAILURES) {
                $user->notify((new TwoFactorChanged(TwoFactorEvent::Blocked))->afterCommit());
            }

            return SecondFactorResult::Refused;
        });
    }

    /**
     * Seconds to wait before another code is checked, or 0.
     */
    public function availableIn(User $user): int
    {
        return RateLimiter::tooManyAttempts($this->key($user), self::MAX_FAILURES)
            ? max(1, RateLimiter::availableIn($this->key($user)))
            : 0;
    }

    private function useAppCode(User $user, string $code): bool
    {
        try {
            $encryptedKey = $user->getRawOriginal('two_factor_secret');
            $key = is_string($encryptedKey) ? Crypt::decryptString($encryptedKey) : null;
        } catch (DecryptException $exception) {
            // The application key was lost: the recovery codes, which do not need it, are the way back in.
            report($exception);
            $key = null;
        }

        $step = $key === null ? null : $this->authenticator->stepOf($code, $key, $user->two_factor_last_step ?? 0);

        return $step !== null && $user->forceFill(['two_factor_last_step' => $step])->save();
    }

    private function useRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];
        $left = array_values(array_diff($codes, [RecoveryCodes::hash($code)]));

        return count($left) < count($codes) && $user->forceFill(['two_factor_recovery_codes' => $left])->save();
    }

    private function key(User $user): string
    {
        return 'two-factor|'.$user->id;
    }
}
