<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\LoginLimiter;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Session key of the account whose confirmation link was just opened.
     */
    public const string CONFIRMING_USER = 'auth.confirming_user';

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
     * @throws ValidationException
     */
    public function authenticate(LoginLimiter $limiter): void
    {
        $email = $this->string('email')->toString();
        $ip = $this->ip() ?? 'unknown';

        $this->ensureIsNotRateLimited($limiter->availableIn($email, $ip));

        if (! Auth::attemptWhen(
            $this->only('email', 'password'),
            fn (User $user): bool => $user->canSignIn() || $user->id === $this->session()->get(self::CONFIRMING_USER),
            $this->boolean('remember')
        )) {
            $limiter->hit($email, $ip);

            // The same answer for a wrong password, an unknown account and an unverified one.
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        $limiter->clear($email, $ip);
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
