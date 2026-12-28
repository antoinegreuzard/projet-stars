<?php

namespace Tests\Feature;

use App\Models\Star;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_accounts_cannot_be_changed(): void
    {
        config(['demo.enabled' => true]);
        $user = User::factory()->create();

        $this->get('/register')->assertForbidden();
        $this->post('/register')->assertForbidden();
        $this->actingAs($user)->patch('/profile')->assertForbidden();
        $this->actingAs($user)->put('/password')->assertForbidden();
        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertForbidden();
        $this->assertModelExists($user);
    }

    public function test_visitors_do_not_see_or_revoke_the_tokens_of_each_other(): void
    {
        config(['demo.enabled' => true]);
        $user = User::factory()->create();
        $token = $user->createToken('The laptop of a visitor')->accessToken;

        $this->actingAs($user)->get('/profile')->assertOk()->assertDontSee('The laptop of a visitor');
        $this->actingAs($user)->delete("/profile/tokens/{$token->id}")->assertForbidden();
        $this->assertModelExists($token);
    }

    public function test_two_factor_authentication_is_refused(): void
    {
        config(['demo.enabled' => true]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/two-factor', ['current_password' => 'password'])->assertForbidden();
        $this->actingAs($user)->put('/profile/two-factor', ['code' => '123456'])->assertForbidden();
        $this->actingAs($user)->delete('/profile/two-factor', ['current_password' => 'password'])->assertForbidden();
        $this->assertFalse($user->refresh()->hasTwoFactor());
    }

    public function test_uploads_are_refused(): void
    {
        config(['demo.enabled' => true]);

        $this->actingAs(User::factory()->create())->post('/dashboard/stars', [
            'first_name' => 'Nora',
            'name' => 'Valmont',
            'category' => 'film',
            'image' => UploadedFile::fake()->image('nora.jpg'),
        ])->assertSessionHasErrors('image');
    }

    public function test_the_demo_content_can_be_seeded_and_used(): void
    {
        config(['demo.enabled' => true]);
        $disk = Storage::fake('public');
        $this->seed();

        $published = Star::query()->published()->get();
        $this->assertGreaterThan(10, $published->count());
        $portraits = $published->pluck('image', 'slug')->filter();
        $this->assertTrue($portraits->has('antoine-greuzard'));
        $this->assertGreaterThan(5, $portraits->count());
        $this->assertLessThan($published->count(), $portraits->count(), 'Some stars keep the drawn poster.');
        $portraits->each(fn (string $path) => $disk->assertExists($path));
        $this->post('/login', [
            'email' => config('demo.accounts.editor'),
            'password' => config('demo.password'),
        ])->assertRedirect('/dashboard');
        $this->assertTrue(User::query()->where('email', config('demo.accounts.editor'))->sole()->isEditor());
    }

    public function test_the_demo_content_is_refused_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->expectException(RuntimeException::class);
        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();
    }
}
