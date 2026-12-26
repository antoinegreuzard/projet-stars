<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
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

        RateLimiter::for('star-mutations', fn (Request $request): array => [
            Limit::perMinute((int) config('stars.mutation_rate_limits.per_user'))
                ->by('star-mutations:user:'.(string) ($request->user()?->getAuthIdentifier() ?? 'guest')),
            Limit::perMinute((int) config('stars.mutation_rate_limits.per_ip'))
                ->by('star-mutations:ip:'.($request->ip() ?? 'unknown')),
        ]);
    }
}
