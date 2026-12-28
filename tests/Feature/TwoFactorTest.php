<?php

namespace Tests\Feature;

use App\Actions\Accounts\EnableTwoFactor;
use App\Enums\TwoFactorEvent;
use App\Models\User;
use App\Notifications\TwoFactorChanged;
use App\Support\Authenticator;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function setupKey(): string
    {
        $key = '';
        $this->get('/profile')->assertInertia(function (Page $page) use (&$key): void {
            $key = $page->toArray()['props']['twoFactor']['setup']['key'];
        });

        return $key;
    }

    private function assertTold(User $user, TwoFactorEvent $event): void
    {
        Notification::assertSentTo($user, fn (TwoFactorChanged $sent): bool => $sent->event === $event);
    }

    public function test_it_is_turned_on_with_the_password_then_a_code(): void
    {
        $user = User::factory()->create();
        $user->createToken('Laptop');
        $this->actingAs($user);

        $this->post('/profile/two-factor', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->get('/profile')->assertInertia(fn (Page $page) => $page->where('twoFactor.setup', null));

        $this->post('/profile/two-factor', ['current_password' => 'password'])->assertRedirect('/profile');
        $key = $this->setupKey();
        $this->get('/profile')->assertInertia(fn (Page $page) => $page
            ->where('twoFactor.enabled', false)
            ->where('twoFactor.setup.qr_code', fn (string $image): bool => str_starts_with($image, 'data:image/svg+xml;base64,')));

        $this->put('/profile/two-factor', ['code' => '000'])->assertSessionHasErrors('code');
        $this->assertFalse($user->refresh()->hasTwoFactor());
        $this->assertSame(1, $user->tokens()->count());

        $this->put('/profile/two-factor', ['code' => $this->appCode($key)])->assertSessionHasNoErrors();
        $this->assertTrue($user->refresh()->hasTwoFactor());
        $this->assertSame(0, $user->tokens()->count(), 'The password alone was enough to get them.');
        $this->assertTold($user, TwoFactorEvent::TurnedOn);

        // This browser stays signed in and sees the recovery codes once.
        $this->get('/profile')->assertOk()->assertInertia(fn (Page $page) => $page
            ->where('twoFactor.enabled', true)
            ->where('twoFactor.setup', null)
            ->has('twoFactor.recovery_codes', 8));
        $this->get('/profile')->assertInertia(fn (Page $page) => $page
            ->where('twoFactor.recovery_codes', [])
            ->where('twoFactor.recovery_codes_left', 8));
    }

    public function test_an_unfinished_setup_changes_nothing(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/profile/two-factor', ['current_password' => 'password']);
        $key = $this->setupKey();

        $this->travel(11)->minutes();
        $this->put('/profile/two-factor', ['code' => $this->appCode($key)])->assertSessionHasErrors('code');

        $this->post('/profile/two-factor', ['current_password' => 'password']);
        $this->delete('/profile/two-factor/setup')->assertRedirect('/profile');
        $this->get('/profile')->assertInertia(fn (Page $page) => $page->where('twoFactor.setup', null));
        $this->assertFalse($user->refresh()->hasTwoFactor());
        Notification::assertNothingSent();
    }

    public function test_turning_it_on_ends_the_other_sessions_and_their_remember_me(): void
    {
        $user = User::factory()->create();
        $cookie = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => true])
            ->getCookie(Auth::getRecallerName());
        $this->assertNotNull($cookie);
        $this->get('/profile')->assertOk();

        // From another browser.
        app(EnableTwoFactor::class)($user, UserFactory::TWO_FACTOR_KEY, $this->appCode());
        $this->app->make('auth')->forgetGuards();

        $this->withCookie($cookie->getName(), (string) $cookie->getValue())->get('/profile')->assertRedirect('/login');
        $this->get('/')->assertOk()->assertInertia(fn (Page $page) => $page->where('auth.user', null));
    }

    public function test_the_database_gives_neither_the_key_nor_the_recovery_codes(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $this->actingAs($user)->post('/profile/two-factor', ['current_password' => 'password']);
        $key = $this->setupKey();
        $database = fn (): string => DB::table('users')->get()->toJson()
            .DB::table('sessions')->pluck('payload')->map(fn (mixed $payload): string => (string) base64_decode((string) $payload))->implode('');

        $this->assertStringContainsString('two_factor', $database());
        $this->assertStringNotContainsString($key, $database());

        $this->put('/profile/two-factor', ['code' => $this->appCode($key)]);
        $this->assertStringNotContainsString($key, $database());
        $stored = $database();

        $this->get('/profile')->assertInertia(function (Page $page) use ($stored): void {
            foreach ($page->toArray()['props']['twoFactor']['recovery_codes'] as $code) {
                $this->assertStringNotContainsString($code, $stored);
                $this->assertStringNotContainsString(str_replace('-', '', $code), $stored);
            }
        });
        $this->assertStringNotContainsString('two_factor', $user->refresh()->toJson());
    }

    public function test_the_app_is_replaced_with_a_code_and_the_old_one_works_until_then(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $user->createToken('Laptop');
        $this->actingAs($user);

        $this->post('/profile/two-factor', ['current_password' => 'password'])->assertSessionHasErrors('code');
        $this->post('/profile/two-factor', ['current_password' => 'wrong', 'code' => UserFactory::RECOVERY_CODE])
            ->assertSessionHasErrors('current_password');
        $this->assertSame(1, $user->refresh()->recoveryCodesLeft(), 'A wrong password does not use up the code.');

        $this->post('/profile/two-factor', ['current_password' => 'password', 'code' => UserFactory::RECOVERY_CODE]);
        $key = $this->setupKey();
        $this->assertSame(UserFactory::TWO_FACTOR_KEY, $user->refresh()->two_factor_secret);

        $this->travel(1)->minutes();
        $this->put('/profile/two-factor', ['code' => $this->appCode($key)])->assertSessionHasNoErrors();
        $this->assertSame($key, $user->refresh()->two_factor_secret);
        $this->assertSame(8, $user->recoveryCodesLeft());
        $this->assertSame(1, $user->tokens()->count());
        $this->assertTold($user, TwoFactorEvent::Replaced);
        $this->get('/profile')->assertOk();
    }

    public function test_the_app_can_be_replaced_when_the_application_key_was_lost(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        DB::table('users')->update(['two_factor_secret' => 'unreadable']);
        $this->actingAs($user->refresh());

        $this->post('/profile/two-factor', ['current_password' => 'password', 'code' => UserFactory::RECOVERY_CODE]);
        $key = $this->setupKey();
        $this->put('/profile/two-factor', ['code' => $this->appCode($key)])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $this->assertSame($key, $user->refresh()->two_factor_secret);
    }

    public function test_new_recovery_codes_need_a_code_of_the_app(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user);

        $this->post('/profile/two-factor/recovery-codes', ['current_password' => 'password', 'code' => UserFactory::RECOVERY_CODE])
            ->assertSessionHasErrors('code');
        $this->post('/profile/two-factor/recovery-codes', ['current_password' => 'password', 'code' => $this->appCode()])
            ->assertSessionHasNoErrors();

        $this->get('/profile')->assertInertia(fn (Page $page) => $page->has('twoFactor.recovery_codes', 8));
        $this->assertSame(8, $user->refresh()->recoveryCodesLeft());

        $this->actingAs(User::factory()->create())
            ->post('/profile/two-factor/recovery-codes', ['current_password' => 'password'])
            ->assertNotFound();
    }

    public function test_it_is_turned_off_with_the_password_and_a_code(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user);

        $this->delete('/profile/two-factor', ['current_password' => 'password'])->assertSessionHasErrors('code');
        $this->assertTrue($user->refresh()->hasTwoFactor());

        $this->delete('/profile/two-factor', ['current_password' => 'password', 'code' => $this->appCode()])
            ->assertSessionHasNoErrors();
        $this->assertFalse($user->refresh()->hasTwoFactor());
        $this->assertNull($user->two_factor_secret);
        $this->assertSame(0, $user->recoveryCodesLeft());
        $this->assertTold($user, TwoFactorEvent::TurnedOff);
        $this->get('/profile')->assertOk();
    }

    public function test_the_emails_are_in_the_language_of_the_account_and_hold_no_secret(): void
    {
        $this->app->setLocale('fr');

        foreach (TwoFactorEvent::cases() as $event) {
            $mail = (new TwoFactorChanged($event))->toMail();

            $this->assertStringNotContainsString('wo-factor', $mail->subject.implode(' ', $mail->introLines));
            $this->assertNotSame('', $mail->subject);
        }
    }

    public function test_the_qr_code_is_drawn_here(): void
    {
        $image = app(Authenticator::class)->qrCode(User::factory()->create(), UserFactory::TWO_FACTOR_KEY);

        $this->assertStringContainsString('<svg', (string) base64_decode(substr($image, strlen('data:image/svg+xml;base64,'))));
    }
}
