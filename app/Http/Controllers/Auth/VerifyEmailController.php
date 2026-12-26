<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the email address from a valid signed link as verified.
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);
        $currentUser = $request->user();

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        abort_if(
            $currentUser !== null
            && (string) $currentUser->getAuthIdentifier() !== (string) $user->getAuthIdentifier(),
            403
        );

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        if ($currentUser !== null) {
            return redirect()->intended(route('dashboard', ['verified' => 1], absolute: false));
        }

        return redirect(route('login', absolute: false))
            ->with('status', 'Email verified. You can now log in.');
    }
}
