<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const STATUS = 'If an account matches that email, we will send a password reset link.';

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

    #[Group('regression')]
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

    #[Group('regression')]
    public function test_reset_link_response_does_not_reveal_an_existing_email(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'known@example.com']);

        $existingResponse = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $unusedResponse = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unused@example.com']);

        foreach ([$existingResponse, $unusedResponse] as $response) {
            $response->assertRedirect('/forgot-password');
            $response->assertSessionHasNoErrors();
            $response->assertSessionHas('status', self::STATUS);
        }

        $this->assertSame($existingResponse->getStatusCode(), $unusedResponse->getStatusCode());
        $this->assertSame($existingResponse->headers->get('Location'), $unusedResponse->headers->get('Location'));
        $this->assertSame($existingResponse->getContent(), $unusedResponse->getContent());
        Notification::assertSentTo($user, ResetPassword::class);
    }

    #[Group('regression')]
    public function test_reset_link_requests_are_throttled_by_ip(): void
    {
        Notification::fake();

        foreach (range(1, 10) as $attempt) {
            $this->post('/forgot-password', ['email' => "unused{$attempt}@example.com"])
                ->assertRedirect();
        }

        $this->post('/forgot-password', ['email' => 'another@example.com'])
            ->assertTooManyRequests();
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

    #[Group('regression')]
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

    #[Group('regression')]
    public function test_a_reset_confirms_the_address_of_a_new_account(): void
    {
        $user = User::factory()->unverified()->create();

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->post('/login', ['email' => $user->email, 'password' => 'new-password']);
        $this->assertAuthenticatedAs($user);
    }
}
