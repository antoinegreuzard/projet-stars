<?php

use App\Http\Middleware\BlockInDemo;
use App\Http\Middleware\EnsureSecondFactor;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLanguage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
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
            EnsureSecondFactor::class,
            SetLanguage::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // A session without its code is signed out before a route asks who is there.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureSecondFactor::class);

        // The error page of an unknown profile needs the language and the shared data too. Inertia also has to see the
        // redirection of a session that was signed out, or the browser would repeat a PUT request on the login page.
        $middleware->prependToPriorityList(AuthenticatesSessions::class, SetLanguage::class);
        $middleware->prependToPriorityList(AuthenticatesSessions::class, HandleInertiaRequests::class);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // In the same process, not with command(), which sends the logs of the container to /dev/null.
        // Without withoutOverlapping(): each profile is locked, and a killed run would block the next ones for a day.
        $schedule->call(fn (): int => Artisan::call('stars:publish-scheduled'))->name('stars:publish-scheduled')->everyMinute();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A code that was refused may still be valid: it must not stay in the session, which is stored in clear.
        $exceptions->dontFlash(['code']);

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
