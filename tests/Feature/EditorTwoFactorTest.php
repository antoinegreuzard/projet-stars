<?php

namespace Tests\Feature;

use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Page;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EditorTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const array PROFILE = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function withoutIt(): User
    {
        return User::factory()->editor()->withoutTwoFactor()->create();
    }

    #[TestWith([StarStatus::InReview, 'published'], 'publish')]
    #[TestWith([StarStatus::Published, 'draft'], 'unpublish')]
    public function test_the_status_changes_only_with_it(StarStatus $from, string $to): void
    {
        $star = Star::factory()->create(['status' => $from]);
        $site = "/dashboard/stars/{$star->slug}/status";
        $api = "/api/v1/stars/{$star->slug}/status";
        $editor = $this->withoutIt();
        $own = Star::factory()->for($editor, 'author')->create(['status' => $from]);

        $this->actingAs($editor)->patch($site, ['status' => $to])->assertForbidden();
        $this->patch("/dashboard/stars/{$own->slug}/status", ['status' => $to])->assertForbidden();
        Sanctum::actingAs(User::factory()->create());
        $answer = $this->patchJson($api, ['status' => $to]);
        $this->assertTrue($answer->isClientError());
        Sanctum::actingAs($editor);
        $this->patchJson($api, ['status' => $to])
            ->assertStatus($answer->status())
            ->assertJsonPath('message', $answer->json('message'));
        $this->patchJson("/api/v1/stars/{$own->slug}/status", ['status' => $to])->assertForbidden();
        $this->assertSame($from, $star->refresh()->status);
        $this->assertSame($from, $own->refresh()->status);

        Sanctum::actingAs(User::factory()->editor()->create());
        $this->patchJson($api, ['status' => $to])->assertOk();
    }

    public function test_the_profile_of_someone_else_opens_and_changes_only_with_it(): void
    {
        $star = Star::factory()->create(['status' => StarStatus::Draft]);
        $page = "/dashboard/stars/{$star->slug}";
        $editor = $this->withoutIt();

        $this->actingAs($editor)->get($page)->assertForbidden();
        $this->put($page, self::PROFILE)->assertForbidden();
        $this->delete($page)->assertForbidden();
        $this->get("/stars/{$star->slug}")->assertNotFound();
        Sanctum::actingAs($editor);
        $this->getJson("/api/v1/stars/{$star->slug}")->assertNotFound();
        $this->assertTrue($this->putJson("/api/v1/stars/{$star->slug}", self::PROFILE)->isClientError());
        $this->assertTrue($this->deleteJson("/api/v1/stars/{$star->slug}")->isClientError());
        $this->assertModelExists($star);

        $this->actingAs(User::factory()->editor()->create(), 'web')->get($page)->assertOk();
        $this->delete($page)->assertRedirect();
        $this->assertModelMissing($star);
    }

    public function test_the_dashboard_says_what_is_missing_until_it_is_on(): void
    {
        Star::factory()->create();
        $editor = $this->withoutIt();

        $this->actingAs($editor)->get('/dashboard')->assertInertia(fn (Page $page) => $page
            ->where('auth.user.role', 'editor')
            ->where('auth.user.is_editor', false)
            ->has('stars.data', 0));

        // Turned on from this browser: the rights come back at once.
        $this->post('/profile/two-factor', ['current_password' => 'password']);
        $key = '';
        $this->get('/profile')->assertInertia(function (Page $page) use (&$key): void {
            $key = $page->toArray()['props']['twoFactor']['setup']['key'];
        });
        $this->put('/profile/two-factor', ['code' => $this->appCode($key)])->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertInertia(fn (Page $page) => $page
            ->where('auth.user.is_editor', true)
            ->has('stars.data', 1));
    }

    public function test_an_editor_replaces_the_app_but_cannot_turn_it_off(): void
    {
        $editor = User::factory()->editor()->create();
        $this->actingAs($editor);

        $this->get('/profile')->assertInertia(fn (Page $page) => $page->where('twoFactor.required', true));
        $this->delete('/profile/two-factor', ['current_password' => 'password', 'code' => $this->appCode()])->assertForbidden();
        $this->assertTrue($editor->refresh()->isEditor());
        Notification::assertNothingSent();

        $this->post('/profile/two-factor', ['current_password' => 'password', 'code' => UserFactory::RECOVERY_CODE])
            ->assertSessionHasNoErrors();
    }

    public function test_a_reset_keeps_the_role_but_puts_its_rights_on_hold(): void
    {
        $editor = User::factory()->editor()->create();

        $this->artisan('user:reset-two-factor', ['email' => $editor->email])->assertSuccessful();

        $this->assertTrue($editor->refresh()->hasEditorRole());
        $this->assertFalse($editor->isEditor());
    }

    #[TestWith(['local', false, 'editor@example.com', true], 'sample account in development')]
    #[TestWith(['local', false, 'someone@example.com', false], 'other account in development')]
    #[TestWith(['production', false, 'editor@example.com', false], 'sample address in production')]
    #[TestWith(['production', true, 'editor@example.com', true], 'demo')]
    public function test_only_shared_accounts_are_exempt(string $environment, bool $demo, string $email, bool $expected): void
    {
        $this->app->detectEnvironment(fn (): string => $environment);
        config(['demo.enabled' => $demo]);

        $this->assertSame($expected, User::factory()->editor()->withoutTwoFactor()->make(['email' => $email])->isEditor());
    }
}
