<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\DisableTwoFactor;
use App\Actions\Accounts\EnableTwoFactor;
use App\Http\Requests\SecondFactorRequest;
use App\Models\User;
use App\Support\Authenticator;
use App\Support\TwoFactorSession;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorSession $twoFactor) {}

    /**
     * Start the setup of an app. Nothing changes in the account yet.
     */
    public function store(SecondFactorRequest $request, #[CurrentUser] User $user, Authenticator $authenticator): RedirectResponse
    {
        $request->check($user);
        $this->twoFactor->startSetup($authenticator->newKey());

        return to_route('profile.edit');
    }

    /**
     * Finish the setup with a code from the new app.
     */
    public function update(Request $request, #[CurrentUser] User $user, EnableTwoFactor $enable): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:100']]);
        $key = $this->twoFactor->setupKey();

        if ($key === null) {
            $this->twoFactor->endSetup();

            throw ValidationException::withMessages(['code' => __('This setup has expired. Start again.')]);
        }

        $recoveryCodes = $enable($user, $key, $request->string('code')->toString());

        if ($recoveryCodes === null) {
            throw ValidationException::withMessages(['code' => __('This code is not correct.')]);
        }

        // This browser stays signed in, with a new "remember me" if it had one.
        Auth::login($user, $request->cookies->has(Auth::getRecallerName()));
        $this->twoFactor->endSetup();
        $this->twoFactor->pass($user);
        $this->twoFactor->showRecoveryCodes($recoveryCodes);

        return to_route('profile.edit')->with('success', __('Two-factor authentication is on.'));
    }

    public function cancel(): RedirectResponse
    {
        $this->twoFactor->endSetup();

        return to_route('profile.edit');
    }

    public function destroy(SecondFactorRequest $request, #[CurrentUser] User $user, DisableTwoFactor $disable): RedirectResponse
    {
        $request->check($user);
        $this->twoFactor->endSetup();
        $disable($user);

        return to_route('profile.edit')->with('success', __('Two-factor authentication is off.'));
    }
}
