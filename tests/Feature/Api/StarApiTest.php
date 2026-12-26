<?php

namespace Tests\Feature\Api;

use App\Actions\Stars\UpdateStar;
use App\Data\StarData;
use App\Enums\StarCategory;
use App\Models\Star;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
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

    public function test_a_draft_is_not_public(): void
    {
        $draft = Star::factory()->create();

        $this->getJson("/api/v1/stars/{$draft->slug}")->assertForbidden();
        $this->getJson('/api/v1/stars/nobody')->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson('/api/v1/stars/'.Star::factory()->published()->create()->slug)->assertOk();
    }

    public function test_a_token_gives_its_owner_access_to_their_drafts(): void
    {
        $draft = Star::factory()->create();
        $token = fn (User $user): string => $user->createToken('test')->plainTextToken;

        $this->withToken($token($draft->author))->getJson("/api/v1/stars/{$draft->slug}")->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token(User::factory()->create()))->getJson("/api/v1/stars/{$draft->slug}")->assertForbidden();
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
