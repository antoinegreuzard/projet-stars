<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const STATUS = 'If the details can be used, check the submitted email for the next step.';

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

        $user = User::query()->firstWhere('email', 'test@example.com');

        $this->assertGuest();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Contributor, $user->role);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check('password', $user->password));
        $response->assertRedirect(route('login', absolute: false));
        $response->assertSessionHas('status', self::STATUS);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    #[Group('regression')]
    public function test_registration_does_not_reveal_an_existing_email(): void
    {
        Notification::fake();

        $existingUser = User::factory()->create(['email' => 'known@example.com']);
        $payload = [
            'name' => 'Test User',
            'password' => 'different-password',
            'password_confirmation' => 'different-password',
        ];

        $existingResponse = $this->post('/register', [...$payload, 'email' => $existingUser->email]);
        $unusedResponse = $this->post('/register', [...$payload, 'email' => 'unused@example.com']);

        foreach ([$existingResponse, $unusedResponse] as $response) {
            $response->assertRedirect(route('login', absolute: false));
            $response->assertSessionHasNoErrors();
            $response->assertSessionHas('status', self::STATUS);
        }

        $this->assertSame($existingResponse->getStatusCode(), $unusedResponse->getStatusCode());
        $this->assertSame($existingResponse->headers->get('Location'), $unusedResponse->headers->get('Location'));
        $this->assertSame($existingResponse->getContent(), $unusedResponse->getContent());
        $this->assertTrue(Hash::check('password', $existingUser->fresh()->password));
        $this->assertDatabaseHas('users', ['email' => 'unused@example.com']);
    }

    #[Group('regression')]
    public function test_registration_is_throttled_by_recipient(): void
    {
        Notification::fake();

        $payload = [
            'name' => 'Test User',
            'email' => 'recipient@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        foreach (range(1, 3) as $attempt) {
            $this->post('/register', $payload)->assertRedirect(route('login', absolute: false));
        }

        $this->post('/register', $payload)->assertTooManyRequests();
    }

    #[Group('regression')]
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

    #[Group('regression')]
    public function test_deleted_account_cannot_trigger_repeated_verification_email(): void
    {
        Notification::fake();

        $registration = [
            'name' => 'Test User',
            'email' => 'recipient@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $this->post('/register', $registration)->assertRedirect(route('login', absolute: false));
        $firstUser = User::query()->sole();

        $this->actingAs($firstUser)->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->post('/register', $registration)->assertRedirect(route('login', absolute: false));
        $secondUser = User::query()->sole();

        Notification::assertSentTo($firstUser, VerifyEmail::class);
        Notification::assertNotSentTo($secondUser, VerifyEmail::class);
        Notification::assertCount(1);

        $this->actingAs($secondUser)->post('/email/verification-notification')
            ->assertSessionHas('status', 'We sent a link to this address less than an hour ago. You can ask for a new one in 60 minutes.');
        Notification::assertCount(1);

        $this->travel(61)->minutes();
        $this->post('/email/verification-notification')
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($secondUser, VerifyEmail::class);
        Notification::assertCount(2);
    }
}
