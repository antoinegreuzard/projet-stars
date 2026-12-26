<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockInDemo
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(config()->boolean('demo.enabled'), Response::HTTP_FORBIDDEN, 'This is turned off on the demo.');

        return $next($request);
    }
}
