<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\CurrentPassword;
use App\Rules\SecondFactorCode;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change to two-factor authentication: the password, and a code when it is already on.
 */
class SecondFactorRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(#[CurrentUser] User $user): array
    {
        return [
            'current_password' => ['required', new CurrentPassword($user)],
            'code' => $user->hasTwoFactor() ? ['required', 'string', 'max:100'] : ['exclude'],
        ];
    }

    /**
     * Use up the code, once the password is known to be correct.
     */
    public function check(User $user, bool $acceptRecoveryCode = true): void
    {
        if ($user->hasTwoFactor()) {
            $this->validate(['code' => [new SecondFactorCode($user, $acceptRecoveryCode)]]);
            $user->refresh();
        }
    }
}
