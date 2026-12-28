<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\SecondFactorCode;
use App\Support\TwoFactorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorChallengeController extends Controller
{
    public function __construct(private readonly TwoFactorSession $twoFactor) {}

    public function create(): Response|RedirectResponse
    {
        return $this->twoFactor->signInUser() === null
            ? $this->startAgain()
            : Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->twoFactor->signInUser();

        if ($user === null) {
            return $this->startAgain();
        }

        $request->validate(['code' => ['bail', 'required', 'string', 'max:100', new SecondFactorCode($user)]]);

        $codesBefore = $user->recoveryCodesLeft();

        // Read again: what was changed while the code was checked ends the sessions, so it must stop this one too.
        $user = $this->twoFactor->signInUser();

        if ($user === null) {
            return $this->startAgain();
        }

        $codesLeft = $user->recoveryCodesLeft();

        Auth::login($user, $this->twoFactor->signInIsRemembered());
        $request->session()->regenerate();
        $this->twoFactor->pass($user);

        $response = redirect()->intended(route('dashboard', absolute: false));

        return $codesLeft < $codesBefore
            ? $response->with('success', __('You used a recovery code. Codes left: :count.', ['count' => $codesLeft]))
            : $response;
    }

    private function startAgain(): RedirectResponse
    {
        return to_route('login')->with('status', __('Log in again to enter a code.'));
    }
}
