<?php

namespace Tests\Feature;

use App\Enums\StarStatus;
use App\Models\Star;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('regression')]
class SitemapInvalidationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_public_profile_changes_refresh_the_cached_sitemap(): void
    {
        $published = Star::factory()->published()->create();
        $this->get('/sitemap.xml')->assertOk()->assertSee($published->slug);

        $published->status = StarStatus::Draft;
        $published->save();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($published->slug);

        $newlyPublished = Star::factory()->published()->create();
        $this->get('/sitemap.xml')->assertOk()->assertSee($newlyPublished->slug);

        $newlyPublished->delete();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($newlyPublished->slug);
    }

    public function test_the_work_on_unpublished_profiles_keeps_the_cached_sitemap(): void
    {
        Star::factory()->published()->create();
        $draft = Star::factory()->create();
        $this->get('/sitemap.xml')->assertOk();
        $read = 0;
        Star::retrieved(function () use (&$read): void {
            $read++;
        });

        foreach ([StarStatus::InReview, StarStatus::Draft] as $status) {
            $draft->status = $status;
            $draft->save();
            $this->get('/sitemap.xml')->assertOk();
        }
        $draft->delete();
        $this->get('/sitemap.xml')->assertOk();

        $this->assertSame(0, $read);
    }
}
