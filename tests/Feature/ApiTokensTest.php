<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ApiTokenLimits;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class ApiTokensTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_account_page_lists_the_active_tokens_of_the_person(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        $user = User::factory()->create();
        $user->createToken('Expired', expiresAt: now());
        $old = $user->createToken('Without an end')->accessToken;
        $new = $user->createToken('Laptop', expiresAt: now()->addYear());
        User::factory()->create()->createToken('Of someone else');

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertDontSee($new->accessToken->token)
            ->assertInertia(fn (Assert $page) => $page
                ->has('tokens', 2)
                ->where('tokens.0', [
                    'id' => $new->accessToken->id,
                    'name' => 'Laptop',
                    'last_used_at' => null,
                    'expires_at' => '2027-12-28T10:00:00.000000Z',
                    'created_at' => '2026-12-28T10:00:00.000000Z',
                ])
                ->where('tokens.1.id', $old->id)
                ->where('tokens.1.expires_at', null));
    }

    #[Group('regression')]
    public function test_the_account_page_caps_a_legacy_oversized_token_collection(): void
    {
        $user = User::factory()->create();
        $newest = $user->createToken('Device 1')->accessToken;

        foreach (range(2, ApiTokenLimits::MAX_ACTIVE + 5) as $number) {
            $newest = $user->createToken("Device {$number}")->accessToken;
        }

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tokens', ApiTokenLimits::MAX_ACTIVE)
                ->where('tokens.0.id', $newest->id));
    }

    public function test_a_revoked_token_stops_working_and_the_others_do_not(): void
    {
        // Someone who has just changed their address must still be able to do it.
        $user = User::factory()->unverified()->create();
        $lost = $user->createToken('Lost phone');
        $kept = $user->createToken('Laptop');

        $this->actingAs($user)->delete("/profile/tokens/{$lost->accessToken->id}")
            ->assertRedirect('/profile')
            ->assertSessionHas('success', 'Token revoked.');

        foreach ([[$lost, 401], [$kept, 204]] as [$token, $status]) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token->plainTextToken)->deleteJson('/api/v1/tokens/current')->assertStatus($status);
        }
    }

    public function test_nobody_revokes_the_token_of_someone_else(): void
    {
        $token = User::factory()->create()->createToken('Laptop')->accessToken;

        $this->delete("/profile/tokens/{$token->id}")->assertRedirect('/login');
        // An editor has no more rights here.
        $this->actingAs(User::factory()->editor()->create())->delete("/profile/tokens/{$token->id}")->assertNotFound();
        $this->delete('/profile/tokens/999999')->assertNotFound();
        $this->delete('/profile/tokens/'.str_repeat('9', 30))->assertNotFound();

        $this->assertModelExists($token);
    }

    #[Group('regression')]
    public function test_revocation_uses_one_bounded_ownership_query(): void
    {
        $user = User::factory()->create();
        $lost = $user->createToken('Lost phone')->accessToken;
        foreach (range(1, 5) as $number) {
            $user->createToken("Kept device {$number}");
        }

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            if (str_starts_with(strtolower(ltrim($query->sql)), 'select')
                && str_contains($query->sql, 'personal_access_tokens')) {
                $queries[] = $query->sql;
            }
        });

        $this->actingAs($user)->delete("/profile/tokens/{$lost->id}")->assertRedirect('/profile');

        $this->assertCount(1, $queries);
        $query = $queries[0] ?? '';
        $this->assertStringContainsString('tokenable_id', $query);
        $this->assertStringContainsString('limit 1', strtolower($query));
        $this->assertModelMissing($lost);
        $this->assertSame(5, $user->tokens()->count());
    }

    #[Group('regression')]
    public function test_an_oversized_identifier_is_rejected_before_querying_tokens(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Laptop')->accessToken;
        $queries = [];

        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            if (str_contains($query->sql, 'personal_access_tokens')) {
                $queries[] = $query->sql;
            }
        });

        $this->actingAs($user)->delete('/profile/tokens/'.str_repeat('9', 30))->assertNotFound();

        $this->assertSame([], $queries);
        $this->assertModelExists($token);
    }

    #[Group('regression')]
    public function test_token_revocations_are_throttled_per_account(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (range(1, ApiTokenLimits::REVOCATIONS_PER_MINUTE_PER_USER) as $token) {
            $this->delete("/profile/tokens/{$token}")->assertNotFound();
        }

        $this->delete('/profile/tokens/999')->assertTooManyRequests();
    }
}
