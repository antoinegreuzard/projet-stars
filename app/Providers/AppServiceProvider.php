<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        JsonResource::withoutWrapping();

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()->id ?? $request->ip()));

        RateLimiter::for('registration', fn (Request $request): array => $this->anonymousAccountLimits($request, 'registration'));
        RateLimiter::for('password-reset', fn (Request $request): array => $this->anonymousAccountLimits($request, 'password-reset'));
    }

    /**
     * @return list<Limit>
     */
    private function anonymousAccountLimits(Request $request, string $action): array
    {
        $email = $request->input('email');
        $recipient = is_string($email)
            ? Str::lower($email)
            : 'invalid|'.($request->ip() ?? 'unknown');

        return [
            Limit::perMinute(10)->by($action.'|ip|'.($request->ip() ?? 'unknown')),
            Limit::perMinute(3)->by($action.'|email|'.hash('sha256', $recipient)),
        ];
    }
}
