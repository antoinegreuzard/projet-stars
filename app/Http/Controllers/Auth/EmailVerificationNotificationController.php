<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(#[CurrentUser] User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $minutes = (int) ceil($user->verificationEmailAvailableIn() / 60);

        if ($minutes > 0) {
            return back()->with('status', trans_choice(
                'We sent a link to this address less than an hour ago. You can ask for a new one in :count minute.|We sent a link to this address less than an hour ago. You can ask for a new one in :count minutes.',
                $minutes,
            ));
        }

        $user->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
