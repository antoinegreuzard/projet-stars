<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Symfony\Component\HttpFoundation\Response;

/**
 * For the files that a page loads while the visitor goes on. The session is read, then written back whole at the end:
 * a slow file would undo what another request has written in the meantime, such as the message "Draft saved.".
 */
class KeepSessionUnchanged
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->session()->setHandler(new NullSessionHandler);

        return $next($request);
    }
}
