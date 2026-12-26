<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        Notification::assertSentTo(User::query()->sole(), VerifyEmail::class);
    }

    public function test_registration_is_rate_limited_by_ip_address(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/register', [
                'name' => 'Test User',
                'email' => "test{$attempt}@example.com",
                'password' => 'short',
                'password_confirmation' => 'short',
            ])->assertSessionHasErrors('password');
        }

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'limited@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertTooManyRequests();

        $this->assertDatabaseMissing('users', ['email' => 'limited@example.com']);
    }

    public function test_deleted_account_cannot_trigger_repeated_verification_email(): void
    {
        Notification::fake();

        $registration = [
            'name' => 'Test User',
            'email' => 'recipient@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $this->post('/register', $registration)->assertRedirect(route('dashboard', absolute: false));
        $firstUser = User::query()->sole();

        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->post('/register', $registration)->assertRedirect(route('dashboard', absolute: false));
        $secondUser = User::query()->sole();

        Notification::assertSentTo($firstUser, VerifyEmail::class);
        Notification::assertNotSentTo($secondUser, VerifyEmail::class);
        Notification::assertCount(1);

        $this->travel(61)->minutes();
        $this->post('/email/verification-notification')
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($secondUser, VerifyEmail::class);
        Notification::assertCount(2);
    }
}
