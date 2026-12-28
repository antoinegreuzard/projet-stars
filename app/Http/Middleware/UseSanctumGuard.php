<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class UseSanctumGuard
{
    /**
     * Recognise the token on public routes too, so that authors can read their own drafts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $previous = Auth::getDefaultDriver();
        Auth::shouldUse('sanctum');

        // The session middleware, which runs last on the way out, works with the guard it started with.
        return tap($next($request), fn () => Auth::shouldUse($previous));
    }
}
