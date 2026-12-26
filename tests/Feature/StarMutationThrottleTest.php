<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('regression')]
class StarMutationThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const array VALID = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

    public function test_dashboard_and_api_mutations_share_the_user_limit(): void
    {
        config()->set('stars.mutation_rate_limits.per_user', 1);
        config()->set('stars.mutation_rate_limits.per_ip', 10);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/dashboard/stars', self::VALID)->assertRedirect();
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/stars', [...self::VALID, 'name' => 'Roux'])->assertTooManyRequests();
    }

    public function test_the_ip_limit_is_shared_between_accounts(): void
    {
        config()->set('stars.mutation_rate_limits.per_user', 10);
        config()->set('stars.mutation_rate_limits.per_ip', 1);

        $this->actingAs(User::factory()->create())->post('/dashboard/stars', self::VALID)->assertRedirect();
        $this->actingAs(User::factory()->create())
            ->post('/dashboard/stars', [...self::VALID, 'name' => 'Roux'])
            ->assertTooManyRequests();
    }
}
