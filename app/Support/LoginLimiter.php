<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Counts the failed sign-ins of the last minute. The site and the API share the counts, so that neither is a way
 * around the other.
 */
final class LoginLimiter
{
    /** One visitor who tries the passwords of one account. */
    public const int PER_ACCOUNT_AND_IP = 5;

    /** Many visitors who try the passwords of one account. */
    public const int PER_ACCOUNT = 10;

    /** One visitor who tries a common password on many accounts. */
    public const int PER_IP = 20;

    /**
     * Seconds to wait before another attempt, or 0.
     */
    public function availableIn(string $email, string $ip): int
    {
        return max(
            $this->wait($this->pairKey($email, $ip), self::PER_ACCOUNT_AND_IP),
            $this->wait($this->ipKey($ip), self::PER_IP),
            $this->accountAvailableIn($email),
        );
    }

    private function accountAvailableIn(string $email): int
    {
        // The passwords of the demo accounts are public: this limit would only let a visitor lock the others out.
        return config()->boolean('demo.enabled') ? 0 : $this->wait($this->accountKey($email), self::PER_ACCOUNT);
    }

    public function hit(string $email, string $ip): void
    {
        foreach ([$this->pairKey($email, $ip), $this->accountKey($email), $this->ipKey($ip)] as $key) {
            RateLimiter::hit($key);
        }
    }

    /**
     * Forget the typing errors of someone who got in. The other counts stay: signing in to one's own account must not
     * reset them in the middle of an attack.
     */
    public function clear(string $email, string $ip): void
    {
        RateLimiter::clear($this->pairKey($email, $ip));
    }

    /**
     * MySQL ignores some invisible characters when it looks for an address. Each of them would give new attempts on the
     * same account: an address that is not counted with the one of the account must not open it.
     */
    public function countsTogether(string $typedEmail, string $accountEmail): bool
    {
        return $this->accountKey($typedEmail) === $this->accountKey($accountEmail);
    }

    private function wait(string $key, int $limit): int
    {
        return RateLimiter::tooManyAttempts($key, $limit) ? max(1, RateLimiter::availableIn($key)) : 0;
    }

    private function pairKey(string $email, string $ip): string
    {
        return $this->accountKey($email).'|'.$ip;
    }

    private function accountKey(string $email): string
    {
        return 'login|account|'.hash('sha256', Str::transliterate(Str::lower($email)));
    }

    private function ipKey(string $ip): string
    {
        return 'login|ip|'.$ip;
    }
}
