<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_link_uses_the_configured_origin(): void
    {
        Notification::fake();
        config(['app.url' => 'https://stars.example.test']);

        $user = User::factory()->create();

        $this->withHeaders([
            'Host' => 'attacker.example',
            'X-Forwarded-Host' => 'forwarded-attacker.example',
            'X-Forwarded-Proto' => 'http',
        ])->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;
            $parts = parse_url($url);
            parse_str($parts['query'] ?? '', $query);

            $this->assertSame('https', $parts['scheme'] ?? null);
            $this->assertSame('stars.example.test', $parts['host'] ?? null);
            $this->assertSame('/reset-password/'.$notification->token, $parts['path'] ?? null);
            $this->assertSame($user->email, $query['email'] ?? null);

            return true;
        });
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $apiToken = $user->createToken('Laptop')->plainTextToken;
        $user->createToken('Phone');

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

            $response->assertSessionHasNoErrors();

            return true;
        });

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
        $this->assertDatabaseEmpty('personal_access_tokens');
        $this->withToken($apiToken)->deleteJson('/api/v1/tokens/current')->assertUnauthorized();
    }

    public function test_invalid_reset_token_does_not_revoke_api_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('Laptop');

        $this->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }
}
