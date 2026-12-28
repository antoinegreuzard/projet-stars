<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\RenewRecoveryCodes;
use App\Http\Requests\SecondFactorRequest;
use App\Models\User;
use App\Support\TwoFactorSession;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class RecoveryCodeController extends Controller
{
    public function store(
        SecondFactorRequest $request,
        #[CurrentUser] User $user,
        RenewRecoveryCodes $renew,
        TwoFactorSession $twoFactor,
    ): RedirectResponse {
        abort_unless($user->hasTwoFactor(), 404);
        $request->check($user, acceptRecoveryCode: false);
        $twoFactor->showRecoveryCodes($renew($user));

        return to_route('profile.edit')->with('success', __('The old recovery codes no longer work.'));
    }
}
