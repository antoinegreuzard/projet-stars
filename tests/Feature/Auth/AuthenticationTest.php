<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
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
}
