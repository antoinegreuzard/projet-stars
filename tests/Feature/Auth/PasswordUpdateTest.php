<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use JsonException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @throws JsonException
     */
    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();
        $user->createToken('Laptop');
        $user->createToken('Phone');

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();
        $user->createToken('Laptop');

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    #[Group('regression')]
    public function test_a_new_password_signs_the_other_browsers_out(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/profile')->assertOk();

        // Changed from another browser, or from a reset link.
        User::query()->findOrFail($user->id)->update(['password' => 'new-password']);
        $this->app['auth']->forgetGuards();

        // 303: with a 302, the browser would send a PATCH request to the login page.
        $this->patch('/profile', ['name' => 'Intruder', 'email' => $user->email], ['X-Inertia' => 'true'])
            ->assertStatus(303)
            ->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotSame('Intruder', $user->refresh()->name);
    }

    public function test_the_browser_that_changes_the_password_stays_signed_in(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();

        $this->get('/profile')->assertOk();
    }
}
