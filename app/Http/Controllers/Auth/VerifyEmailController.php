<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Confirm the address of a valid signed link.
     *
     * Anyone can sign up with someone else's address. The link alone must then not activate the account, or its
     * owner would open it to a password chosen by a stranger: a visitor also has to log in.
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);
        $currentUser = $request->user();

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        abort_if($currentUser !== null && ! $currentUser->is($user), 403);

        if ($currentUser === null) {
            if ($user->hasVerifiedEmail()) {
                return redirect(route('login', absolute: false))
                    ->with('status', __('Email verified. You can now log in.'));
            }

            $request->session()->put(LoginRequest::CONFIRMING_USER, $user->id);

            return redirect()->guest(route('login', absolute: false))
                ->with('status', __('Log in to confirm your email address.'));
        }

        $request->session()->forget(LoginRequest::CONFIRMING_USER);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended(route('dashboard', ['verified' => 1], absolute: false));
    }
}
