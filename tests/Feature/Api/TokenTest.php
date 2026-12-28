<?php

namespace Tests\Feature\Api;

use App\Actions\Accounts\EnableTwoFactor;
use App\Actions\Accounts\VerifySecondFactor;
use App\Models\User;
use App\Support\ApiTokenLimits;
use App\Support\LoginLimiter;
use Database\Factories\UserFactory;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
    public function test_expired_tokens_are_replaced_but_the_active_token_limit_is_enforced(): void
    {
        $user = User::factory()->create();
        $expired = $user->createToken('Expired', expiresAt: now()->subSecond())->accessToken;
        foreach (range(1, ApiTokenLimits::MAX_ACTIVE - 1) as $number) {
            $user->createToken("Device {$number}", expiresAt: now()->addYear());
        }
        $credentials = ['email' => $user->email, 'password' => 'password', 'device_name' => 'Last device'];

        $this->postJson('/api/v1/tokens', $credentials)->assertCreated();
        $this->assertModelMissing($expired);

        $this->postJson('/api/v1/tokens', $credentials)
            ->assertJsonValidationErrors(['device_name' => 'Revoke an existing token before creating another.']);
        $this->assertSame(ApiTokenLimits::MAX_ACTIVE, $user->tokens()->count());
    }

    #[Group('regression')]
    public function test_a_request_refused_by_the_limit_does_not_use_up_the_recovery_code(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        foreach (range(1, ApiTokenLimits::MAX_ACTIVE) as $number) {
            $user->createToken("Device {$number}");
        }
        $credentials = ['email' => $user->email, 'password' => 'password', 'device_name' => 'Next', 'code' => UserFactory::RECOVERY_CODE];

        $this->postJson('/api/v1/tokens', $credentials)->assertJsonValidationErrors('device_name');
        $this->assertSame(1, $user->refresh()->recoveryCodesLeft());

        $user->tokens()->oldest('id')->firstOrFail()->delete();
        $this->postJson('/api/v1/tokens', $credentials)->assertCreated();
    }

    #[Group('regression')]
    public function test_losing_the_last_place_to_another_request_does_not_use_up_the_recovery_code(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        foreach (range(2, ApiTokenLimits::MAX_ACTIVE) as $number) {
            $user->createToken("Device {$number}");
        }
        // The other request ends just before this one takes the lock of the account.
        $other = fn () => $user->tokens()->count() < ApiTokenLimits::MAX_ACTIVE && $user->createToken('Other request');
        Event::listen(TransactionBeginning::class, $other);

        $this->postJson('/api/v1/tokens', [
            'email' => $user->email, 'password' => 'password', 'device_name' => 'Late', 'code' => UserFactory::RECOVERY_CODE,
        ])->assertJsonValidationErrors('device_name');

        $this->assertSame(1, $user->refresh()->recoveryCodesLeft());
        $this->assertSame(0, $user->tokens()->where('name', 'Late')->count());
    }

    #[Group('regression')]
    public function test_a_first_token_does_not_lock_the_place_of_the_token_of_another_account(): void
    {
        $user = User::factory()->create();
        $deletions = [];
        DB::listen(function (QueryExecuted $query) use (&$deletions): void {
            if (str_starts_with($query->sql, 'delete') && str_contains($query->sql, 'personal_access_tokens')) {
                $deletions[] = $query->sql;
            }
        });

        $this->postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'First'])
            ->assertCreated();

        // On MySQL, a condition on the date that matches no row still locks the place between two rows.
        $this->assertStringNotContainsString('expires_at', implode("\n", $deletions));
    }

    #[Group('regression')]
    public function test_a_wrong_code_counts_as_a_failure_and_creates_no_token(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $credentials = ['email' => $user->email, 'password' => 'password', 'device_name' => 'Laptop', 'code' => 'wrong'];

        foreach (range(1, VerifySecondFactor::MAX_FAILURES) as $attempt) {
            $this->travel(1)->minutes();
            $this->postJson('/api/v1/tokens', $credentials)->assertJsonValidationErrors(['code' => 'This code is not correct.']);
        }

        $this->postJson('/api/v1/tokens', ['code' => UserFactory::RECOVERY_CODE] + $credentials)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(1, $user->refresh()->recoveryCodesLeft());
    }

    #[Group('regression')]
    public function test_a_visitor_of_the_demo_cannot_take_every_token(): void
    {
        config()->set('demo.enabled', true);
        $user = User::factory()->create();
        $oldest = $user->createToken('Oldest', expiresAt: now()->addYear())->accessToken;
        foreach (range(2, ApiTokenLimits::MAX_ACTIVE) as $number) {
            $user->createToken("Visitor {$number}", expiresAt: now()->addYear());
        }

        $this->postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'Next visitor'])
            ->assertCreated();

        $this->assertModelMissing($oldest);
        $this->assertSame(ApiTokenLimits::MAX_ACTIVE, $user->tokens()->count());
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

    public function test_a_protected_account_needs_a_code(): void
    {
        $credentials = ['email' => User::factory()->withTwoFactor()->create()->email, 'password' => 'password', 'device_name' => 'Laptop'];

        $this->postJson('/api/v1/tokens', ['password' => 'wrong', 'code' => $this->appCode()] + $credentials)
            ->assertJsonValidationErrorFor('email')
            ->assertJsonMissingValidationErrors('code');
        $this->postJson('/api/v1/tokens', $credentials)
            ->assertJsonValidationErrors(['code' => 'A two-factor code is required.'])
            ->assertJsonMissingValidationErrors('email');
        $this->postJson('/api/v1/tokens', ['code' => '000'] + $credentials)
            ->assertJsonValidationErrors(['code' => 'This code is not correct.']);
        $this->assertDatabaseEmpty('personal_access_tokens');

        $this->postJson('/api/v1/tokens', ['code' => $this->appCode()] + $credentials)->assertCreated();
        $this->postJson('/api/v1/tokens', ['code' => $this->appCode()] + $credentials)->assertUnprocessable();
    }

    public function test_wrong_codes_on_the_site_count_for_the_api(): void
    {
        $credentials = ['email' => User::factory()->withTwoFactor()->create()->email, 'password' => 'password', 'device_name' => 'Laptop'];
        $this->post('/login', $credentials);

        foreach (range(1, 5) as $attempt) {
            $this->post('/two-factor-challenge', ['code' => '000']);
        }

        $this->postJson('/api/v1/tokens', ['code' => $this->appCode()] + $credentials)
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_a_code_is_ignored_when_it_is_not_needed(): void
    {
        $this->postJson('/api/v1/tokens', [
            'email' => User::factory()->create()->email,
            'password' => 'password',
            'device_name' => 'Laptop',
            'code' => 123456,
        ])->assertCreated();
    }

    public function test_the_format_of_a_code_says_nothing_about_the_password(): void
    {
        $this->postJson('/api/v1/tokens', [
            'email' => User::factory()->withTwoFactor()->create()->email,
            'password' => 'wrong',
            'device_name' => 'Laptop',
            'code' => ['123456'],
        ])->assertJsonValidationErrorFor('email')->assertJsonMissingValidationErrors('code');
    }

    public function test_no_token_is_given_when_the_account_is_protected_during_the_request(): void
    {
        $user = User::factory()->create();
        // Turned on elsewhere just after the request has read the account.
        $isFirst = true;
        User::retrieved(function () use ($user, &$isFirst): void {
            if ($isFirst) {
                $isFirst = false;
                app(EnableTwoFactor::class)($user, UserFactory::TWO_FACTOR_KEY, $this->appCode());
            }
        });

        $this->postJson('/api/v1/tokens', ['email' => $user->email, 'password' => 'password', 'device_name' => 'Laptop'])
            ->assertUnprocessable();
        $this->assertDatabaseEmpty('personal_access_tokens');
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
