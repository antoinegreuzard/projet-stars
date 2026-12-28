<?php

namespace Tests\Feature;

use App\Models\User;
use App\Rules\CurrentPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    #[Group('regression')]
    public function test_a_new_address_does_not_lock_its_owner_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => $user->name,
            'email' => 'typing-error@example.com',
            'current_password' => 'password',
        ]);
        $this->post('/logout');
        $this->post('/login', ['email' => 'typing-error@example.com', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->refresh()->hasVerifiedEmail());
        $this->get('/dashboard')->assertRedirect(route('verification.notice', absolute: false));
    }

    #[Group('regression')]
    public function test_a_new_address_needs_the_current_password(): void
    {
        $user = User::factory()->create(['email' => 'sacha@example.com']);
        $details = ['name' => 'Sacha', 'email' => 'someone-else@example.com'];

        $this->actingAs($user)->patch('/profile', $details)->assertSessionHasErrors('current_password');
        $this->patch('/profile', [...$details, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');

        $this->assertSame('sacha@example.com', $user->refresh()->email);
        $this->assertNotNull($user->email_verified_at);
    }

    #[Group('regression')]
    public function test_deleting_the_account_deletes_its_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('Laptop');

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    #[Group('regression')]
    public function test_an_open_session_cannot_guess_the_password(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // All the forms share one count.
        $this->put('/password', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->patch('/profile', ['name' => 'Nora', 'email' => 'new@example.com', 'current_password' => 'wrong']);
        $this->post('/confirm-password', ['password' => 'wrong'])->assertSessionHasErrors('password');

        foreach (range(4, CurrentPassword::MAX_FAILURES) as $attempt) {
            $this->delete('/profile', ['password' => 'wrong'])->assertSessionHasErrors('password');
        }

        $this->delete('/profile', ['password' => 'password'])->assertSessionHasErrors('password');
        $this->assertModelExists($user);

        $this->travel(61)->seconds();
        $this->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertModelMissing($user);
    }
}
