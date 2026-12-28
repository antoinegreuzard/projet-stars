<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Support\LoginLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class TokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_token_is_issued_then_revoked(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Laptop',
        ])->assertCreated()->json('token');

        $this->withToken($token)->deleteJson('/api/v1/tokens/current')->assertNoContent();

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_wrong_credentials_are_refused_then_throttled(): void
    {
        $credentials = ['email' => User::factory()->create()->email, 'password' => 'wrong', 'device_name' => 'Laptop'];

        foreach (range(1, LoginLimiter::PER_ACCOUNT_AND_IP) as $attempt) {
            $this->postJson('/api/v1/tokens', $credentials)->assertJsonValidationErrorFor('email');
        }

        $this->postJson('/api/v1/tokens', $credentials)->assertTooManyRequests();
        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    #[Group('regression')]
    public function test_unverified_user_cannot_receive_a_token(): void
    {
        $user = User::factory()->unverified()->create();

        $this->postJson('/api/v1/tokens', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'Laptop',
        ])->assertJsonValidationErrorFor('email');

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    #[Group('regression')]
    public function test_an_unknown_account_takes_as_long_as_a_wrong_password(): void
    {
        Hash::shouldReceive('make')->once()->andReturn('');

        $this->postJson('/api/v1/tokens', [
            'email' => 'unknown@example.com',
            'password' => 'password',
            'device_name' => 'Laptop',
        ])->assertJsonValidationErrorFor('email');
    }

    public function test_requests_are_limited_even_with_the_right_password(): void
    {
        $credentials = ['email' => User::factory()->create()->email, 'password' => 'password', 'device_name' => 'Laptop'];

        foreach (range(1, 6) as $attempt) {
            $this->postJson('/api/v1/tokens', $credentials)->assertCreated();
        }

        $this->postJson('/api/v1/tokens', $credentials)->assertTooManyRequests();
    }

    #[Group('regression')]
    public function test_failures_on_the_site_count_for_the_api(): void
    {
        $credentials = ['email' => User::factory()->create()->email, 'password' => 'password', 'device_name' => 'Laptop'];

        foreach (range(1, LoginLimiter::PER_ACCOUNT_AND_IP) as $attempt) {
            $this->post('/login', ['email' => $credentials['email'], 'password' => 'wrong']);
        }

        $this->postJson('/api/v1/tokens', $credentials)->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->postJson('/api/v1/tokens', $credentials)->assertCreated();

        foreach (range(1, LoginLimiter::PER_IP) as $attempt) {
            $this->post('/login', ['email' => "star{$attempt}@example.com", 'password' => 'wrong']);
        }

        $this->postJson('/api/v1/tokens', $credentials)->assertTooManyRequests();
    }

    #[Group('regression')]
    public function test_a_token_expires_after_a_year(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'password', 'device_name' => 'Laptop'];
        $this->freezeSecond();

        $answer = $this->postJson('/api/v1/tokens', $credentials)
            ->assertCreated()
            ->assertJsonPath('expires_at', now()->addDays(365)->toJSON());

        $this->travel(366)->days();
        $this->withToken($answer->json('token'))->deleteJson('/api/v1/tokens/current')->assertUnauthorized();

        $this->postJson('/api/v1/tokens', $credentials)->assertCreated();
        $this->assertSame(1, $user->tokens()->count());
    }

    #[Group('regression')]
    public function test_a_token_can_be_revoked_before_the_new_address_is_confirmed(): void
    {
        $user = User::factory()->unverified()->create();
        $token = $user->createToken('Laptop')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/stars')->assertForbidden();
        $this->withToken($token)->deleteJson('/api/v1/tokens/current')->assertNoContent();
    }
}
