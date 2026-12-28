<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\LoginLimiter;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Session key of the account whose confirmation link was just opened.
     */
    public const string CONFIRMING_USER = 'auth.confirming_user';

    private ?User $needsCode = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @return User|null The account that still needs a code: it is not signed in
     *
     * @throws ValidationException
     */
    public function authenticate(LoginLimiter $limiter): ?User
    {
        $email = $this->string('email')->toString();
        $ip = $this->ip() ?? 'unknown';

        $this->ensureIsNotRateLimited($limiter->availableIn($email, $ip));

        if (! Auth::attemptWhen(
            $this->only('email', 'password'),
            fn (User $user): bool => $limiter->countsTogether($email, $user->email) && $this->mayEnterWithPassword($user),
            $this->boolean('remember')
        ) && $this->needsCode === null) {
            $limiter->hit($email, $ip);

            // The same answer for a wrong password, an unknown account and an unverified one.
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        $limiter->clear($email, $ip);

        return $this->needsCode;
    }

    /**
     * Called once the password is correct.
     */
    private function mayEnterWithPassword(User $user): bool
    {
        if (! $user->canSignIn() && $user->id !== $this->session()->get(self::CONFIRMING_USER)) {
            return false;
        }

        $checkedPassword = $user->password;

        if ($user->remember_token === null) {
            // Signing in would write one, over the one that ends the older "remember me" when a second factor is set up.
            User::query()->whereKey($user->id)->whereNull('remember_token')->update(['remember_token' => Str::random(60)]);
        }

        // Checking a password is slow: the account may have changed since it was read.
        $user->refresh();

        if ($user->password !== $checkedPassword) {
            return false;
        }

        $this->needsCode = $user->hasTwoFactor() ? $user : null;

        return $this->needsCode === null;
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(int $seconds): void
    {
        if ($seconds === 0) {
            return;
        }

        event(new Lockout($this));

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }
}
