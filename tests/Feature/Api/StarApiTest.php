<?php

namespace Tests\Feature\Api;

use App\Actions\Stars\UpdateStar;
use App\Data\StarData;
use App\Enums\StarCategory;
use App\Models\Star;
use App\Models\User;
use App\Rules\SafeImageDimensions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class StarApiTest extends TestCase
{
    use RefreshDatabase;

    private const array VALID = ['first_name' => 'Nora', 'name' => 'Valmont', 'category' => 'film'];

    public function test_the_list_is_public_and_paginated(): void
    {
        Star::factory()->published()->count(3)->create();
        Star::factory()->create();

        $this->getJson('/api/v1/stars?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['data' => [['id', 'slug', 'first_name', 'name', 'category', 'image']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.user_id');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->getJson('/api/v1/stars?per_page=500&sort=random')->assertJsonValidationErrors(['per_page', 'sort']);
    }

    public function test_a_search_gives_the_results_of_the_catalogue_without_the_passages(): void
    {
        Star::factory()->published()->create(['name' => 'Weber', 'description' => 'Grows roses']);
        Star::factory()->published()->create(['name' => 'Rose', 'description' => null]);
        Star::factory()->create(['name' => 'Draft', 'description' => 'Another rose']);
        $fields = [
            'id', 'slug', 'first_name', 'name', 'category', 'status', 'description', 'description_fr', 'image', 'published_at', 'updated_at',
        ];

        $answer = $this->getJson('/api/v1/stars?search=rose')->assertOk()->assertJsonPath('meta.total', 2);
        $catalogue = $this->get('/?search=rose')->viewData('page')['props']['stars']['data'];

        $this->assertSame(['Rose', 'Weber'], $answer->json('data.*.name'));
        $this->assertSame(array_column($catalogue, 'id'), $answer->json('data.*.id'));
        $this->assertSame($fields, array_keys($answer->json('data.1')));
    }

    public function test_a_draft_is_not_public(): void
    {
        $draft = Star::factory()->create();

        $this->getJson("/api/v1/stars/{$draft->slug}")->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson('/api/v1/stars/nobody')->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson('/api/v1/stars/'.Star::factory()->published()->create()->slug)->assertOk();
    }

    public function test_a_token_gives_its_owner_access_to_their_drafts(): void
    {
        $draft = Star::factory()->create();
        $token = fn (User $user): string => $user->createToken('test')->plainTextToken;

        $this->withToken($token($draft->author))->getJson("/api/v1/stars/{$draft->slug}")->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token(User::factory()->create()))->getJson("/api/v1/stars/{$draft->slug}")->assertNotFound();
    }

    #[Group('regression')]
    public function test_a_token_gives_its_owner_access_to_a_draft_portrait(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('nora.jpg')->store('stars', 'public');
        $draft = Star::factory()->create(['image' => $image]);
        $token = fn (User $user): string => $user->createToken('test')->plainTextToken;
        $portraitUrl = route('stars.portrait', $draft);

        $this->withToken($token($draft->author))->get($portraitUrl)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token(User::factory()->create()))->get($portraitUrl)->assertNotFound();
    }

    public function test_long_names_fit_in_the_slug(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $star = ['first_name' => str_repeat('a', 255), 'name' => str_repeat('b', 255), 'category' => 'film'];

        foreach (range(1, 2) as $_) {
            $slug = $this->postJson('/api/v1/stars', $star)->assertCreated()->json('slug');
            $this->assertLessThanOrEqual(255, strlen($slug));
        }
    }

    public function test_a_slug_taken_at_the_same_moment_is_replaced(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $attempts = 0;
        Star::saving(function (Star $star) use (&$attempts): void {
            if ($star->slug === 'nora-valmont' && ++$attempts === 1) {
                Star::withoutEvents(fn () => Star::factory()->create(['slug' => 'nora-valmont']));
            }
        });

        $this->postJson('/api/v1/stars', self::VALID)->assertCreated();
        $this->assertSame(2, $attempts);
    }

    #[Group('regression')]
    public function test_portraits_over_the_pixel_limit_are_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $image = UploadedFile::fake()->image(
            'too-many-pixels.jpg',
            SafeImageDimensions::MAX_WIDTH,
            intdiv(SafeImageDimensions::MAX_PIXELS, SafeImageDimensions::MAX_WIDTH) + 1,
        );
        $this->assertLessThanOrEqual(2048 * 1024, $image->getSize());

        $this->post('/api/v1/stars', [...self::VALID, 'image' => $image], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseEmpty('stars');
    }

    public function test_writing_needs_a_token(): void
    {
        $star = Star::factory()->create();

        $this->postJson('/api/v1/stars', self::VALID)->assertUnauthorized();
        $this->putJson("/api/v1/stars/{$star->slug}", self::VALID)->assertUnauthorized();
        $this->deleteJson("/api/v1/stars/{$star->slug}")->assertUnauthorized();
        $this->patchJson("/api/v1/stars/{$star->slug}/status", ['status' => 'published'])->assertUnauthorized();
    }

    public function test_a_star_goes_through_its_whole_life(): void
    {
        Sanctum::actingAs(User::factory()->editor()->create());

        $slug = $this->postJson('/api/v1/stars', self::VALID)
            ->assertCreated()
            ->assertJsonPath('status', 'draft')
            ->json('slug');

        $this->putJson("/api/v1/stars/{$slug}", [...self::VALID, 'category' => 'stage'])
            ->assertOk()
            ->assertJsonPath('category', 'stage');
        $this->patchJson("/api/v1/stars/{$slug}/status", ['status' => 'published'])
            ->assertOk()
            ->assertJsonPath('status', 'published');
        $this->patchJson("/api/v1/stars/{$slug}/status", ['status' => 'in_review'])->assertConflict();
        $this->deleteJson("/api/v1/stars/{$slug}")->assertNoContent();

        $this->assertDatabaseEmpty('stars');
    }

    public function test_a_return_to_draft_can_carry_a_comment(): void
    {
        $star = Star::factory()->inReview()->create();
        Sanctum::actingAs(User::factory()->editor()->create());
        $url = "/api/v1/stars/{$star->slug}/status";

        $this->patchJson($url, ['status' => 'published', 'comment' => 'Great.'])->assertJsonValidationErrors('comment');
        $this->patchJson($url, ['status' => 'draft', 'comment' => 'Add a date.'])->assertOk()->assertJsonMissingPath('comment');

        $this->assertSame('Add a date.', $star->activities()->sole()->details['comment']);
    }

    public function test_a_change_of_status_cancels_the_planned_publication_with_the_same_answer(): void
    {
        [$scheduled, $other] = [Star::factory()->scheduled()->create(), Star::factory()->inReview()->create()];
        Sanctum::actingAs(User::factory()->editor()->create());

        $answers = array_map(
            fn (Star $star) => $this->patchJson("/api/v1/stars/{$star->slug}/status", ['status' => 'draft'])->assertOk()->json(),
            [$scheduled, $other],
        );

        $this->assertIsArray($answers[0]);
        $this->assertIsArray($answers[1]);
        $this->assertSame(array_keys($answers[1]), array_keys($answers[0]));
        $this->assertNull($scheduled->refresh()->scheduled_for);
        $this->assertSame('cancelled', $scheduled->activities()->sole()->details['plan']);
    }

    public function test_the_api_does_not_know_what_only_the_dashboard_sends(): void
    {
        $star = Star::factory()->published()->create();
        Sanctum::actingAs(User::factory()->editor()->create());

        $this->getJson('/api/v1/stars?scheduled=maybe')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("/api/v1/stars/{$star->slug}/status", ['status' => 'draft', 'seen' => 'yesterday'])->assertOk();
    }

    public function test_an_update_keeps_the_french_biography_unless_it_is_sent(): void
    {
        $star = Star::factory()->create(['description_fr' => 'Interprète des détectives.']);
        Sanctum::actingAs(User::factory()->editor()->create());

        $this->putJson("/api/v1/stars/{$star->slug}", self::VALID)
            ->assertOk()
            ->assertJsonPath('description', null)
            ->assertJsonPath('description_fr', 'Interprète des détectives.');
        $this->putJson("/api/v1/stars/{$star->slug}", [...self::VALID, 'description_fr' => null])
            ->assertOk()
            ->assertJsonPath('description_fr', null);
    }

    public function test_an_update_keeps_the_previous_values_in_the_history_only(): void
    {
        $star = Star::factory()->create([...self::VALID, 'description' => 'Plays detectives.']);
        Sanctum::actingAs($star->author);

        $this->putJson("/api/v1/stars/{$star->slug}", [...self::VALID, 'description' => 'Juggles.'])
            ->assertOk()
            ->assertDontSee('Plays detectives.')
            ->assertJsonMissingPath('activities');

        $this->assertEquals(
            [['field' => 'description', 'before' => 'Plays detectives.', 'after' => 'Juggles.']],
            $star->activities()->sole()->field_changes,
        );
    }

    public function test_an_update_keeps_a_french_biography_saved_in_the_meantime(): void
    {
        $star = Star::factory()->create();
        Star::query()->whereKey($star->id)->update(['description_fr' => 'Interprète des détectives.']);

        app(UpdateStar::class)($star->author, $star, new StarData('Nora', 'Valmont', StarCategory::Film, keepDescriptionFr: true));

        $this->assertSame('Interprète des détectives.', $star->refresh()->description_fr);
    }

    public function test_a_contributor_cannot_touch_the_stars_of_others(): void
    {
        $star = Star::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->putJson("/api/v1/stars/{$star->slug}", self::VALID)->assertForbidden();
        $this->deleteJson("/api/v1/stars/{$star->slug}")->assertForbidden();
        $this->patchJson("/api/v1/stars/{$star->slug}/status", ['status' => 'in_review'])->assertForbidden();
    }
}
