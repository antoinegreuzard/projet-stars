<?php

namespace App\Providers;

use App\Models\Star;
use App\Models\User;
use App\Observers\StarObserver;
use App\Support\ApiTokenLimits;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The dates are in UTC. In the time zone of the server, those of the hour skipped in spring would be refused.
        config([
            'database.connections.mysql.timezone' => '+00:00',
            'database.connections.mariadb.timezone' => '+00:00',
        ]);
    }

    public function boot(): void
    {
        // Only the public pages, for search engines. A form drawn before its scripts load could be sent too early, with
        // the password in the address.
        Inertia::disableSsr(fn (): bool => ! request()->routeIs('home', 'stars.show'));

        Model::shouldBeStrict(! $this->app->isProduction());

        JsonResource::withoutWrapping();

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->user()->id ?? $request->ip()));

        RateLimiter::for('sitemap', fn (Request $request): Limit => Limit::perMinute(
            config()->integer('stars.sitemap.rate_limit_per_minute')
        )->by('sitemap|'.($request->ip() ?? 'unknown')));

        Star::observe(StarObserver::class);

        // As slow as checking a password: a quick refusal would tell that the account does not exist.
        Event::listen(function (Failed $event): void {
            if ($event->user === null) {
                Hash::make(Str::random());
            }
        });

        // Links sent by email never use the host of the request, which a visitor can forge.
        ResetPassword::createUrlUsing(function (mixed $user, string $token): string {
            assert($user instanceof User);

            return $this->canonicalUrl(route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], absolute: false));
        });
        VerifyEmail::createUrlUsing(function (mixed $user): string {
            assert($user instanceof User);

            return $this->canonicalUrl(URL::temporarySignedRoute('verification.verify', now()->addHour(), [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ], absolute: false));
        });

        RateLimiter::for('star-mutations', fn (Request $request): array => [
            Limit::perMinute(config()->integer('stars.mutation_rate_limits.per_user'))
                ->by('star-mutations:user:'.($request->user()->id ?? 'guest')),
            Limit::perMinute(config()->integer('stars.mutation_rate_limits.per_ip'))
                ->by('star-mutations:ip:'.($request->ip() ?? 'unknown')),
        ]);

        RateLimiter::for('token-revocations', fn (Request $request): array => [
            Limit::perMinute(ApiTokenLimits::REVOCATIONS_PER_MINUTE_PER_USER)
                ->by('token-revocations:user:'.($request->user()->id ?? 'guest')),
            Limit::perMinute(ApiTokenLimits::REVOCATIONS_PER_MINUTE_PER_IP)
                ->by('token-revocations:ip:'.($request->ip() ?? 'unknown')),
        ]);

        RateLimiter::for('registration', fn (Request $request): array => $this->anonymousAccountLimits($request, 'registration', perIp: 5));
        RateLimiter::for('password-reset', fn (Request $request): array => $this->anonymousAccountLimits($request, 'password-reset', perIp: 10));
    }

    private function canonicalUrl(string $path): string
    {
        return rtrim(config()->string('app.url'), '/').$path;
    }

    /**
     * @return list<Limit>
     */
    private function anonymousAccountLimits(Request $request, string $action, int $perIp): array
    {
        $email = $request->input('email');
        $recipient = is_string($email)
            ? Str::lower($email)
            : 'invalid|'.($request->ip() ?? 'unknown');

        return [
            Limit::perMinute($perIp)->by($action.'|ip|'.($request->ip() ?? 'unknown')),
            Limit::perMinute(3)->by($action.'|email|'.hash('sha256', $recipient)),
        ];
    }
}
