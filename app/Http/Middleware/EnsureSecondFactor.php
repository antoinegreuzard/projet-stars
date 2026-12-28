<?php

namespace App\Http\Middleware;

use App\Support\TwoFactorSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a session that did not give a code for the current app of a protected account. It ends the other sessions
 * when two-factor authentication is turned on, and covers any way to sign in that would forget to ask for a code.
 */
class EnsureSecondFactor
{
    public function __construct(private readonly TwoFactorSession $twoFactor) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if ($user !== null && $user->hasTwoFactor() && ! $this->twoFactor->hasPassed($user)) {
            if ($guard->viaRemember()) {
                // This cookie was given after a code: turning it on makes the older ones useless.
                $this->twoFactor->pass($user);
            } else {
                // Not logout(), which would end the "remember me" of the other browsers too.
                $guard->logoutCurrentDevice();
                $request->session()->invalidate();
            }
        }

        return $next($request);
    }
}
