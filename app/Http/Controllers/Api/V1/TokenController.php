<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Accounts\VerifySecondFactor;
use App\Enums\SecondFactorResult;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiTokenLimits;
use App\Support\LoginLimiter;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class TokenController extends Controller
{
    private const int LIFETIME_IN_DAYS = 365;

    #[OA\Post(
        path: '/api/v1/tokens',
        summary: 'Get an API token',
        requestBody: new OA\RequestBody(content: new OA\JsonContent(
            required: ['email', 'password', 'device_name'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
                new OA\Property(property: 'device_name', type: 'string', example: 'My laptop'),
                new OA\Property(property: 'code', description: 'Only for an account with two-factor authentication: a code from the app, or a recovery code', type: 'string', example: '123456'),
            ]
        )),
        tags: ['Tokens'],
        responses: [
            new OA\Response(response: 201, description: 'Token created', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'token', type: 'string'),
                    new OA\Property(property: 'expires_at', description: 'One year later', type: 'string', format: 'date-time'),
                ]
            )),
            new OA\Response(response: 422, description: 'Wrong email or password, a new account that has not confirmed its email address yet, or an account that already has 25 active tokens. When the errors contain "code", the password is correct but the account needs a two-factor code, or this one is wrong'),
            new OA\Response(response: 429, description: 'Too many requests, too many failed sign-ins to this account or from this IP address, or too many wrong two-factor codes'),
        ]
    )]
    public function store(Request $request, LoginLimiter $limiter, VerifySecondFactor $verify): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
        ]);

        $email = $request->string('email')->toString();
        $ip = $request->ip() ?? 'unknown';
        $seconds = $limiter->availableIn($email, $ip);

        if ($seconds > 0) {
            throw new TooManyRequestsHttpException($seconds, 'Too Many Attempts.');
        }

        $user = User::query()->firstWhere('email', $email);

        if ($user === null) {
            // As slow as checking a password: a quick answer would tell that the account does not exist.
            Hash::make(Str::random());
        }

        if (
            $user === null
            || ! Hash::check($request->string('password')->toString(), $user->password)
            || ! $user->canSignIn()
            || ! $limiter->countsTogether($email, $user->email)
        ) {
            $limiter->hit($email, $ip);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $limiter->clear($email, $ip);
        $code = $this->secondFactorCode($request, $user, $verify);

        $expiresAt = now()->addDays(self::LIFETIME_IN_DAYS);
        $token = DB::transaction(function () use ($request, $user, $verify, $code, $expiresAt): string|SecondFactorResult {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);

            // Checking a password is slow. What was changed in the meantime revokes the tokens: it must cover this one.
            if ($current->password !== $user->password
                || $current->two_factor_confirmed_at?->getTimestamp() !== $user->two_factor_confirmed_at?->getTimestamp()) {
                throw ValidationException::withMessages(['email' => __('auth.failed')]);
            }

            // The user lock serializes issuance, so concurrent requests cannot both take the last available slot.
            $excess = $this->excessTokens($current);

            // A code works only once: it is used up in the transaction that creates the token, after all the refusals.
            // A wrong one is not an exception: it would undo the count of the failures.
            $result = $code === null ? SecondFactorResult::Accepted : $verify($current, $code);

            if ($result !== SecondFactorResult::Accepted) {
                return $result;
            }

            // Read, then deleted by key: a condition that matches nothing would lock the place where another account is
            // about to add its own token.
            $current->tokens()->whereKey($current->tokens()->where('expires_at', '<=', now())->pluck('id'))->delete();

            if ($excess > 0) {
                // Visitors of the demo share its accounts and cannot revoke tokens: one of them must not lock out the others.
                $current->tokens()->whereKey($current->tokens()->oldest('id')->limit($excess)->pluck('id'))->delete();
            }

            return $current->createToken($request->string('device_name')->toString(), expiresAt: $expiresAt)->plainTextToken;
        });

        if ($token === SecondFactorResult::Blocked) {
            throw $this->tooManyCodes($verify->availableIn($user));
        }

        if ($token instanceof SecondFactorResult) {
            throw ValidationException::withMessages(['code' => __('This code is not correct.')]);
        }

        return response()->json([
            'token' => $token,
            'expires_at' => $expiresAt,
        ], 201);
    }

    /**
     * The code to check, or null for an account that does not need one. Only once the password is correct: the answer
     * must not tell others that the account exists or is protected.
     */
    private function secondFactorCode(Request $request, User $user, VerifySecondFactor $verify): ?string
    {
        if (! $user->hasTwoFactor()) {
            return null;
        }

        if (! $request->filled('code')) {
            throw ValidationException::withMessages(['code' => __('A two-factor code is required.')]);
        }

        $seconds = $verify->availableIn($user);

        if ($seconds > 0) {
            throw $this->tooManyCodes($seconds);
        }

        $request->validate(['code' => ['bail', 'string', 'max:100']]);

        return $request->string('code')->toString();
    }

    private function tooManyCodes(int $seconds): TooManyRequestsHttpException
    {
        return new TooManyRequestsHttpException($seconds, 'Too Many Attempts.');
    }

    /**
     * How many of the oldest tokens a new one replaces: only on the demo, elsewhere the request is refused.
     */
    private function excessTokens(User $user): int
    {
        $activeTokens = $user->tokens()
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();
        $excess = $activeTokens - ApiTokenLimits::MAX_ACTIVE + 1;

        if ($excess > 0 && ! config()->boolean('demo.enabled')) {
            throw ValidationException::withMessages([
                'device_name' => 'Revoke an existing token before creating another.',
            ]);
        }

        return $excess;
    }

    #[OA\Delete(
        path: '/api/v1/tokens/current',
        summary: 'Revoke the token used for this request',
        security: [['sanctum' => []]],
        tags: ['Tokens'],
        responses: [new OA\Response(response: 204, description: 'Token revoked')]
    )]
    public function destroy(#[CurrentUser] User $user): Response
    {
        $user->currentAccessToken()->delete();

        return response()->noContent();
    }
}
