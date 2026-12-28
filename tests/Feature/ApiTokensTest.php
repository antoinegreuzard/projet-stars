<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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
}
