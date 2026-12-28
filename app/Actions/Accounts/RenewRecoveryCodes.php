<?php

namespace App\Actions\Accounts;

use App\Models\User;
use App\Support\RecoveryCodes;

class RenewRecoveryCodes
{
    /**
     * @return list<string>
     */
    public function __invoke(User $user): array
    {
        $codes = RecoveryCodes::generate();

        $user->forceFill(['two_factor_recovery_codes' => array_map(RecoveryCodes::hash(...), $codes)])->save();

        return $codes;
    }
}
