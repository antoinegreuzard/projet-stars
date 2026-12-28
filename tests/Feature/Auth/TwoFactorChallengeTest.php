<?php

namespace Tests\Feature\Auth;

use App\Actions\Accounts\EnableTwoFactor;
use App\Models\User;
use App\Support\LoginLimiter;
use Database\Factories\UserFactory;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Validated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class TwoFactorChallengeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return TestResponse<Response>
     */
    private function logIn(User $user, bool $remember = false): TestResponse
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => $remember]);
    }

    public function test_the_password_is_not_enough(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->get('/dashboard/stars/create')->assertRedirect('/login');
        $this->logIn($user, remember: true)
            ->assertRedirect('/two-factor-challenge')
            ->assertCookieMissing(Auth::getRecallerName());
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect('/login');

        $this->get('/two-factor-challenge')->assertInertia(
            fn (AssertableInertia $page) => $page->component('Auth/TwoFactorChallenge')
        );
        $this->post('/two-factor-challenge', ['code' => '000'])->assertSessionHasErrors(['code' => 'This code is not correct.']);
        $this->assertGuest();
        $this->assertNull(session()->getOldInput('code'), 'A refused code may still be valid.');

        $this->post('/two-factor-challenge', ['code' => $this->appCode()])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();
    }

    public function test_the_person_reaches_the_page_they_wanted(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->get('/dashboard/stars/create');
        $this->logIn($user);

        $this->post('/two-factor-challenge', ['code' => $this->appCode()])->assertRedirect('/dashboard/stars/create');
    }

    public function test_a_recovery_code_signs_in_and_tells_how_many_are_left(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->logIn($user);

        $this->post('/two-factor-challenge', ['code' => UserFactory::RECOVERY_CODE])
            ->assertSessionHas('success', 'You used a recovery code. Codes left: 0.');

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_code_has_to_come_within_ten_minutes(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->get('/two-factor-challenge')->assertRedirect('/login');
        $this->logIn($user);

        $this->travel(11)->minutes();

        $this->post('/two-factor-challenge', ['code' => $this->appCode()])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_new_password_stops_a_sign_in_that_waits_for_its_code(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->logIn($user);

        $user->update(['password' => 'a-new-long-password']);

        $this->post('/two-factor-challenge', ['code' => $this->appCode()])->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * @param  array<string, string|null>  $change
     */
    #[Group('regression')]
    #[TestWith([['password' => 'a-new-long-password']], 'new password')]
    #[TestWith([['password' => 'a-new-long-password', 'two_factor_confirmed_at' => null]], 'reset')]
    #[TestWith([['two_factor_confirmed_at' => '2030-01-01 00:00:00']], 'other app')]
    public function test_an_account_changed_just_after_its_code_was_accepted_stays_closed(array $change): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->logIn($user, remember: true);
        $isFirst = true;
        User::updated(function () use ($user, $change, &$isFirst): void {
            if ($isFirst) {
                $isFirst = false;
                $user->forceFill($change)->save();
            }
        });

        $this->post('/two-factor-challenge', ['code' => $this->appCode()])
            ->assertRedirect('/login')
            ->assertCookieMissing(Auth::getRecallerName());

        $this->assertFalse($isFirst);
        $this->assertGuest();
    }

    public function test_a_sign_in_during_the_setup_does_not_keep_access_with_remember_me(): void
    {
        $user = User::factory()->create(['remember_token' => null]);
        // It is turned on elsewhere just after the password was checked, before "remember me" is saved.
        Event::listen(fn (Login $event) => app(EnableTwoFactor::class)($user, UserFactory::TWO_FACTOR_KEY, $this->appCode()));

        $cookie = $this->logIn($user, remember: true)->getCookie(Auth::getRecallerName());
        $this->assertNotNull($cookie);
        $this->flushSession();
        $this->app->make('auth')->forgetGuards();

        $this->withCookie($cookie->getName(), (string) $cookie->getValue())->get('/profile')->assertRedirect('/login');
    }

    public function test_it_is_noticed_when_turned_on_while_the_password_is_checked(): void
    {
        $user = User::factory()->create(['remember_token' => null]);
        Event::listen(fn (Validated $event) => app(EnableTwoFactor::class)($user, UserFactory::TWO_FACTOR_KEY, $this->appCode()));

        $this->logIn($user, remember: true)
            ->assertRedirect('/two-factor-challenge')
            ->assertCookieMissing(Auth::getRecallerName());
        $this->assertGuest();
    }

    public function test_a_password_changed_while_it_is_checked_is_refused(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        Event::listen(fn (Validated $event) => $user->update(['password' => 'a-new-long-password']));

        $this->logIn($user)->assertSessionHasErrors('email');
        $this->get('/two-factor-challenge')->assertRedirect('/login');
    }

    public function test_too_many_wrong_codes_say_how_long_to_wait(): void
    {
        $this->logIn(User::factory()->withTwoFactor()->create());

        foreach (range(1, 5) as $attempt) {
            $this->post('/two-factor-challenge', ['code' => '000']);
        }

        $this->post('/two-factor-challenge', ['code' => $this->appCode()])
            ->assertSessionHasErrors(['code' => 'Too many wrong codes. Minutes to wait: 15.']);
        $this->assertGuest();
    }

    public function test_a_wrong_password_gives_the_same_answer_as_for_any_account(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->get('/two-factor-challenge')->assertRedirect('/login');

        // A correct password that waits for its code is not a failure.
        foreach (range(1, LoginLimiter::PER_ACCOUNT_AND_IP + 1) as $attempt) {
            $this->logIn($user)->assertRedirect('/two-factor-challenge');
        }
    }

    public function test_remember_me_works_once_the_code_is_accepted(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->logIn($user, remember: true);
        $cookie = $this->post('/two-factor-challenge', ['code' => $this->appCode()])->getCookie(Auth::getRecallerName());
        $this->assertNotNull($cookie);

        // The session is over, the cookie remains.
        $this->flushSession();
        $this->app->make('auth')->forgetGuards();
        $this->withCookie($cookie->getName(), (string) $cookie->getValue())->get('/profile')->assertOk();
    }

    public function test_a_confirmation_link_asks_for_the_code_too(): void
    {
        $user = User::factory()->unverified()->withTwoFactor()->create();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ], absolute: false);

        $this->get($link)->assertRedirect('/login');
        $this->logIn($user)->assertRedirect('/two-factor-challenge');
        $this->assertFalse($user->refresh()->hasVerifiedEmail());

        $this->followingRedirects()->post('/two-factor-challenge', ['code' => $this->appCode()])->assertOk();
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }

    public function test_a_new_password_from_a_link_does_not_turn_it_off(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertRedirect('/login');

        $this->post('/login', ['email' => $user->email, 'password' => 'a-new-long-password'])
            ->assertRedirect('/two-factor-challenge');
    }
}
