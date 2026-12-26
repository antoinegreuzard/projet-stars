<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        JsonResource::withoutWrapping();

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()->id ?? $request->ip()));

        ResetPassword::createUrlUsing(
            fn (CanResetPassword $user, string $token): string => rtrim((string) config('app.url'), '/')
                .route('password.reset', [
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ], absolute: false)
        );
        RateLimiter::for('star-mutations', fn (Request $request): array => [
            Limit::perMinute((int) config('stars.mutation_rate_limits.per_user'))
                ->by('star-mutations:user:'.(string) ($request->user()?->getAuthIdentifier() ?? 'guest')),
            Limit::perMinute((int) config('stars.mutation_rate_limits.per_ip'))
                ->by('star-mutations:ip:'.($request->ip() ?? 'unknown')),
        ]);
    }
}
