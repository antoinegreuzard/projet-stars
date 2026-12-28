<?php

namespace App\Rules;

use App\Actions\Accounts\VerifySecondFactor;
use App\Enums\SecondFactorResult;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A code of the app or a recovery code. It is used up: check the other fields first.
 */
final readonly class SecondFactorCode implements ValidationRule
{
    public function __construct(private User $user, private bool $acceptRecoveryCode = true) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $verify = app(VerifySecondFactor::class);
        $result = is_string($value) ? $verify($this->user, $value, $this->acceptRecoveryCode) : SecondFactorResult::Refused;

        if ($result === SecondFactorResult::Refused) {
            $fail(__('This code is not correct.'));
        }

        if ($result === SecondFactorResult::Blocked) {
            $fail(__('Too many wrong codes. Minutes to wait: :minutes.', [
                'minutes' => (int) ceil($verify->availableIn($this->user) / 60),
            ]));
        }
    }
}
