<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\LoginLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    #[Group('regression')]
    public function test_unverified_accounts_have_the_same_login_failure_as_unknown_accounts(): void
    {
        $user = User::factory()->unverified()->create();

        $unverifiedResponse = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $this->assertGuest();

        $unknownResponse = $this->from('/login')->post('/login', [
            'email' => 'unknown@example.com',
            'password' => 'password',
        ]);
        $this->assertGuest();

        foreach ([$unverifiedResponse, $unknownResponse] as $response) {
            $response->assertRedirect('/login');
            $response->assertSessionHasErrors(['email' => trans('auth.failed')]);
        }

        $this->assertSame($unverifiedResponse->getStatusCode(), $unknownResponse->getStatusCode());
        $this->assertSame($unverifiedResponse->headers->get('Location'), $unknownResponse->headers->get('Location'));
        $this->assertSame($unverifiedResponse->getContent(), $unknownResponse->getContent());
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_one_visitor_is_slowed_down_on_one_account(): void
    {
        $user = User::factory()->create();

        foreach (range(1, LoginLimiter::PER_ACCOUNT_AND_IP) as $attempt) {
            $this->failToLogIn($user->email)->assertSessionHasErrors(['email' => trans('auth.failed')]);
        }

        $this->assertBlocked($user->email);
    }

    #[Group('regression')]
    public function test_one_visitor_is_slowed_down_on_many_accounts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, LoginLimiter::PER_IP) as $attempt) {
            $this->failToLogIn("star{$attempt}@example.com")->assertSessionHasErrors(['email' => trans('auth.failed')]);
        }

        $this->assertBlocked($user->email);

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    #[Group('regression')]
    public function test_one_account_is_protected_from_many_visitors(): void
    {
        $user = User::factory()->create();

        $this->failFromManyAddresses($user->email);

        $this->assertBlocked($user->email);
        $this->postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'Laptop'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_a_visitor_cannot_lock_the_others_out_of_the_demo(): void
    {
        config(['demo.enabled' => true]);
        $user = User::factory()->create();

        $this->failFromManyAddresses($user->email);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_signing_in_forgets_the_typing_errors(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 2) as $visit) {
            foreach (range(2, LoginLimiter::PER_ACCOUNT_AND_IP) as $attempt) {
                $this->failToLogIn($user->email);
            }

            $this->post('/login', ['email' => $user->email, 'password' => 'password']);
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    /**
     * Checking a password is slow on purpose. An unknown account has to cost as much, or its answer comes sooner.
     */
    #[Group('regression')]
    public function test_an_unknown_account_takes_as_long_as_a_wrong_password(): void
    {
        Hash::shouldReceive('make')->once()->andReturn('');

        $this->failToLogIn('unknown@example.com')->assertSessionHasErrors(['email' => trans('auth.failed')]);
    }

    /**
     * @return TestResponse<Response>
     */
    private function failToLogIn(string $email, string $ip = '127.0.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/login', ['email' => $email, 'password' => 'wrong-password']);
    }

    private function failFromManyAddresses(string $email): void
    {
        foreach (range(1, LoginLimiter::PER_ACCOUNT) as $visitor) {
            $this->failToLogIn($email, "192.0.2.{$visitor}");
        }

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    }

    private function assertBlocked(string $email): void
    {
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * MySQL ignores these characters and finds the account. The attempts are not counted with its own.
     */
    #[Group('regression')]
    #[TestWith(["edi\u{FE0F}tor@example.com"])]
    #[TestWith(["edi\u{034F}tor@example.com"])]
    #[TestWith(["edi\u{05B0}tor@example.com"])]
    public function test_an_address_with_an_invisible_character_does_not_open_the_account(string $email): void
    {
        $user = User::factory()->create(['email' => 'editor@example.com']);

        $this->assertFalse(app(LoginLimiter::class)->countsTogether($email, $user->email));
        $this->post('/login', ['email' => $email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();
        $this->postJson('/api/v1/tokens', ['email' => $email, 'password' => 'password', 'device_name' => 'Laptop'])
            ->assertJsonValidationErrors(['email' => __('auth.failed')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }
}
