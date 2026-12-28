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
    }
}
