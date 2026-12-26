<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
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

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response->assertSessionHasNoErrors();

            return true;
        });
    }
}
