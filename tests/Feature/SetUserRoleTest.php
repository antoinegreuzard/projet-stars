<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetUserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_changes_the_role(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'editor'])->assertSuccessful();
        $this->assertTrue($user->refresh()->isEditor());

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'contributor'])->assertSuccessful();
        $this->assertFalse($user->refresh()->isEditor());
    }

    public function test_an_editor_needs_two_factor_authentication(): void
    {
        $user = User::factory()->create();

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'editor'])
            ->expectsOutputToContain('must turn on two-factor authentication')
            ->assertFailed();

        $this->assertFalse($user->refresh()->hasEditorRole());
    }

    public function test_the_role_can_always_be_taken_away(): void
    {
        $user = User::factory()->editor()->withoutTwoFactor()->create();

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'contributor'])->assertSuccessful();

        $this->assertFalse($user->refresh()->hasEditorRole());
    }

    public function test_it_refuses_an_unknown_role_or_user(): void
    {
        $user = User::factory()->create();

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'king'])->assertFailed();
        $this->artisan('user:role', ['email' => 'nobody@example.com', 'role' => 'editor'])->assertFailed();
    }
}
