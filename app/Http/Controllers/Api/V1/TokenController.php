<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\LoginLimiter;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
            new OA\Response(response: 422, description: 'Wrong email or password, or a new account that has not confirmed its email address yet'),
            new OA\Response(response: 429, description: 'Too many requests, or too many failed sign-ins to this account or from this IP address'),
        ]
    )]
    public function store(Request $request, LoginLimiter $limiter): JsonResponse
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
        ) {
            $limiter->hit($email, $ip);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $limiter->clear($email, $ip);

        $user->tokens()->where('expires_at', '<', now())->delete();
        $expiresAt = now()->addDays(self::LIFETIME_IN_DAYS);

        return response()->json([
            'token' => $user->createToken($request->string('device_name')->toString(), expiresAt: $expiresAt)->plainTextToken,
            'expires_at' => $expiresAt,
        ], 201);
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
