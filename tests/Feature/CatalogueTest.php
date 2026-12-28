<?php

namespace Tests\Feature;

use App\Enums\StarCategory;
use App\Enums\StarStatus;
use App\Models\Star;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_only_lists_published_stars(): void
    {
        $published = Star::factory()->published()->create();
        Star::factory()->create();
        Star::factory()->inReview()->create();

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Stars/Index')
            ->has('stars.data', 1)
            ->where('stars.data.0.id', $published->id));
    }

    #[Group('regression')]
    public function test_the_first_load_shows_as_many_placeholders_as_stars(): void
    {
        Star::factory()->published()->count(3)->create();

        $html = (string) $this->get('/')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'skeleton aspect-4/5'));
        $this->get('/login')->assertOk()->assertDontSee('first-load');
    }

    public function test_the_status_filter_does_not_reveal_drafts(): void
    {
        Star::factory()->create();

        $this->get('/?status=draft')->assertInertia(fn (Assert $page) => $page->has('stars.data', 0));
    }

    public function test_search_matches_every_word_in_any_order(): void
    {
        Star::factory()->published()->create(['first_name' => 'Nora', 'name' => 'Valmont']);
        Star::factory()->published()->create(['first_name' => 'Nora', 'name' => 'Weber']);

        $this->get('/?search=valm+nora')->assertInertia(fn (Assert $page) => $page
            ->has('stars.data', 1)
            ->where('stars.data.0.name', 'Valmont'));
    }

    #[Group('regression')]
    public function test_search_ignores_accents_and_capitals(): void
    {
        Star::factory()->published()->create(['first_name' => 'Éloïse', 'name' => 'Garçon']);

        foreach (['eloise', 'ÉLOÏSE', 'garcon', "e\u{0301}loise garçon"] as $search) {
            $this->get('/?'.http_build_query(['search' => $search]))
                ->assertInertia(fn (Assert $page) => $page->has('stars.data', 1));
        }
    }

    #[Group('regression')]
    public function test_search_takes_wildcards_literally(): void
    {
        Star::factory()->published()->create(['first_name' => 'Nora', 'name' => 'Valmont']);
        Star::factory()->published()->create(['first_name' => 'DJ', 'name' => '100%_!']);

        foreach (['%', '_', '!', '100%_!'] as $search) {
            $this->get('/?'.http_build_query(['search' => $search]))->assertInertia(fn (Assert $page) => $page
                ->has('stars.data', 1)
                ->where('stars.data.0.first_name', 'DJ'));
        }
    }

    public function test_a_renamed_star_is_found_under_its_new_name(): void
    {
        $star = Star::factory()->published()->create(['first_name' => 'Nora', 'name' => 'Valmont']);
        $star->update(['name' => 'Bérénice']);

        $this->get('/?search=berenice')->assertInertia(fn (Assert $page) => $page->has('stars.data', 1));
        $this->get('/?search=valmont')->assertInertia(fn (Assert $page) => $page->has('stars.data', 0));
    }

    public function test_the_migration_makes_existing_stars_searchable(): void
    {
        $star = Star::factory()->create(['first_name' => 'Zoé', 'name' => 'Noël']);
        $migration = require database_path('migrations/2026_12_28_100000_add_search_name_to_stars_table.php');

        $migration->down();
        $migration->up();

        $this->assertSame('zoe noel', $star->refresh()->search_name);
    }

    public function test_it_filters_by_category(): void
    {
        Star::factory()->published()->create(['category' => StarCategory::Film]);
        Star::factory()->published()->create(['category' => StarCategory::Sport]);

        $this->get('/?category=sport')->assertInertia(fn (Assert $page) => $page
            ->has('stars.data', 1)
            ->where('stars.data.0.category', 'sport'));
    }

    public function test_a_published_star_has_a_public_page(): void
    {
        $star = Star::factory()->published()->create(['category' => StarCategory::Film]);
        $related = Star::factory()->published()->create(['category' => StarCategory::Film]);
        Star::factory()->create(['category' => StarCategory::Film]);

        $this->get("/stars/{$star->slug}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Stars/Show')
            ->where('star.slug', $star->slug)
            ->has('related', 1)
            ->where('related.0.id', $related->id));
    }

    #[Group('regression')]
    public function test_related_profiles_published_at_the_same_time_keep_the_same_order(): void
    {
        $this->freezeSecond();
        [$star, $first, $second, $third] = Star::factory()->published()->count(4)->create(['category' => StarCategory::Film, 'published_at' => now()]);

        $this->get("/stars/{$star->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('related.0.id', $third->id)
            ->where('related.1.id', $second->id)
            ->where('related.2.id', $first->id));
    }

    public function test_a_draft_is_visible_to_its_author_and_to_editors_only(): void
    {
        $star = Star::factory()->create();
        $url = "/stars/{$star->slug}";

        $this->get($url)->assertNotFound()->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404));
        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
        $this->actingAs($star->author)->get($url)->assertOk();
        $this->actingAs(User::factory()->editor()->create())->get($url)->assertOk();
    }

    #[Group('regression')]
    public function test_a_portrait_follows_the_profile_visibility(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('nora.jpg')->store('stars', 'public');
        $star = Star::factory()->published()->create(['image' => $image]);
        $portraitUrl = route('stars.portrait', $star);

        $this->get("/stars/{$star->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('star.image', $portraitUrl));
        $this->get($portraitUrl)
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-cache, private');

        $tag = (string) $this->get($portraitUrl)->headers->get('ETag');
        $this->get($portraitUrl, ['If-None-Match' => $tag])->assertStatus(304);

        $star->status = StarStatus::Draft;
        $star->published_at = null;
        $star->save();

        $this->get($portraitUrl)->assertNotFound();
        $this->get($portraitUrl, ['If-None-Match' => $tag])->assertNotFound();
        $this->actingAs(User::factory()->create())->get($portraitUrl)->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->actingAs($star->author)->get($portraitUrl)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::factory()->editor()->create())->get($portraitUrl)->assertOk();
    }

    public function test_an_unknown_star_shows_the_not_found_page(): void
    {
        $this->get('/stars/nobody')->assertNotFound()->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404));
    }

    #[Group('regression')]
    public function test_newest_first_follows_the_publication(): void
    {
        $old = Star::factory()->published()->create(['created_at' => now()->subYear(), 'published_at' => now()]);
        $recent = Star::factory()->published()->create(['created_at' => now()->subDay(), 'published_at' => now()->subHour()]);

        $this->get('/?sort=newest')->assertInertia(fn (Assert $page) => $page
            ->where('stars.data.0.id', $old->id)
            ->where('stars.data.1.id', $recent->id));
    }

    #[Group('regression')]
    public function test_only_the_first_page_carries_the_routes_and_only_once(): void
    {
        $first = $this->get('/');
        $this->assertSame(1, substr_count((string) $first->getContent(), 'dashboard.stars.create'));
        $version = $first->viewData('page')['version'];
        // Both requests share one process here.
        Inertia::flushShared();

        $this->get('/', ['X-Inertia' => 'true', 'X-Inertia-Version' => $version])
            ->assertOk()
            ->assertJsonMissingPath('props.ziggy');
    }
}
