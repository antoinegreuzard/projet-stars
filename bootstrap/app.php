<?php

use App\Http\Middleware\BlockInDemo;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLanguage;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->throttleApi();
        // A new password signs the other browsers out.
        $middleware->authenticateSessions();
        $middleware->alias(['block-in-demo' => BlockInDemo::class]);
        $middleware->web(append: [
            SetLanguage::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // The error page of an unknown profile needs the language and the shared data too. Inertia also has to see the
        // redirection of a session that was signed out, or the browser would repeat a PUT request on the login page.
        $middleware->prependToPriorityList(AuthenticatesSessions::class, SetLanguage::class);
        $middleware->prependToPriorityList(AuthenticatesSessions::class, HandleInertiaRequests::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($request->is('api/*') || $request->expectsJson() || ! in_array($response->getStatusCode(), [403, 404], true)) {
                return $response;
            }

            return Inertia::render('Error', ['status' => $response->getStatusCode()])
                ->toResponse($request)
                ->setStatusCode($response->getStatusCode());
        });
    })
    ->create();
