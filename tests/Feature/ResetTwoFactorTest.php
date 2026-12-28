<?php

namespace Tests\Feature;

use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ResetTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_account_is_closed_until_a_new_password_is_chosen(): void
    {
        Notification::fake();
        $user = User::factory()->withTwoFactor()->create();
        $user->createToken('Laptop');
        $oldLink = Password::createToken($user);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['code' => $this->appCode()]);
        $this->get('/profile')->assertOk();

        $this->artisan('user:reset-two-factor', ['email' => $user->email])->assertSuccessful();

        $user->refresh();
        $this->assertFalse($user->hasTwoFactor());
        $this->assertFalse(Hash::check('password', $user->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertFalse(Password::tokenExists($user, $oldLink));
        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertSentTo($user, fn (TwoFactorChanged $sent): bool => $sent->event === TwoFactorEvent::Reset);

        $this->app->make('auth')->forgetGuards();
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_an_unknown_address_is_refused(): void
    {
        $this->artisan('user:reset-two-factor', ['email' => 'unknown@example.com'])->assertFailed();
    }
}
