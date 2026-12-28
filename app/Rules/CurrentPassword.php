<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The password of the signed-in user. After too many errors it is no longer checked for a while: an open session must
 * not be a way to guess it.
 */
final readonly class CurrentPassword implements ValidationRule
{
    public const int MAX_FAILURES = 5;

    public function __construct(private User $user) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $key = "current-password|{$this->user->id}";

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILURES)) {
            $seconds = max(1, RateLimiter::availableIn($key));
            $fail('auth.throttle')->translate(['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]);

            return;
        }

        if (! is_string($value) || ! Hash::check($value, $this->user->password)) {
            RateLimiter::hit($key);
            $fail('validation.current_password')->translate();

            return;
        }

        RateLimiter::clear($key);
    }
}
