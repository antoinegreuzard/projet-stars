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
        $user = User::factory()->create();

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'editor'])->assertSuccessful();

        $this->assertTrue($user->refresh()->isEditor());
    }

    public function test_it_refuses_an_unknown_role_or_user(): void
    {
        $user = User::factory()->create();

        $this->artisan('user:role', ['email' => $user->email, 'role' => 'king'])->assertFailed();
        $this->artisan('user:role', ['email' => 'nobody@example.com', 'role' => 'editor'])->assertFailed();
    }
}
