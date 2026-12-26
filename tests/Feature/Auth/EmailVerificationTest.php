<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
            absolute: false,
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    #[Group('regression')]
    public function test_a_visitor_logs_in_to_confirm_their_address(): void
    {
        $user = User::factory()->unverified()->create();
        $link = $this->link($user);

        $this->get($link)
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('status', 'Log in to confirm your email address.');
        $this->assertFalse($user->refresh()->hasVerifiedEmail());

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect($link);
        $this->assertAuthenticatedAs($user);
        $this->get($link)->assertRedirect(route('dashboard', ['verified' => 1], absolute: false));

        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }

    #[Group('regression')]
    public function test_the_link_does_not_activate_an_account_with_the_password_of_a_stranger(): void
    {
        $squatted = User::factory()->unverified()->create();

        $this->get($this->link($squatted));
        $this->post('/login', ['email' => $squatted->email, 'password' => 'new-password'])
            ->assertSessionHasErrors('email');
        $this->assertFalse($squatted->refresh()->hasVerifiedEmail());

        // The stranger does not have the link in their own session.
        $this->flushSession();
        $this->post('/login', ['email' => $squatted->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[Group('regression')]
    public function test_the_link_only_lets_its_own_account_in(): void
    {
        $other = User::factory()->unverified()->create();

        $this->get($this->link(User::factory()->unverified()->create()));
        $this->post('/login', ['email' => $other->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Group('regression')]
    public function test_the_link_uses_the_configured_origin(): void
    {
        Notification::fake();
        config(['app.url' => 'https://stars.example.test']);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('http://attacker.example/email/verification-notification');

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user): bool {
            $url = $notification->toMail($user)->actionUrl;
            $this->assertStringStartsWith('https://stars.example.test/verify-email/', $url);
            $this->get($url)->assertRedirect(route('dashboard', ['verified' => 1], absolute: false));

            return true;
        });
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')],
            absolute: false,
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $response->assertForbidden();
    }

    private function link(User $user): string
    {
        return url(URL::temporarySignedRoute(
            'verification.verify',
            now()->addHour(),
            ['id' => $user->id, 'hash' => sha1($user->email)],
            absolute: false,
        ));
    }
}
