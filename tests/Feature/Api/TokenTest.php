<?php

namespace Tests\Feature\Api;

use App\Models\User;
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

        foreach (range(1, 6) as $attempt) {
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
}
