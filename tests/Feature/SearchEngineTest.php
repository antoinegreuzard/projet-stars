<?php

namespace Tests\Feature;

use App\Models\Star;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class SearchEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_gives_the_complete_address_of_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertContent("User-agent: *\nDisallow:\n\nSitemap: ".url('/sitemap.xml')."\n");
    }

    public function test_the_sitemap_lists_the_published_profiles_only(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        $published = Star::factory()->published()->create();
        $draft = Star::factory()->create();
        Star::factory()->inReview()->for($draft->author, 'author')->create();

        // Whoever asks: the file is the same for everyone.
        foreach ([null, $draft->author, User::factory()->editor()->create()] as $user) {
            $answer = ($user === null ? $this : $this->actingAs($user))->get('/sitemap.xml')
                ->assertOk()
                ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

            $sitemap = simplexml_load_string((string) $answer->getContent());
            $this->assertNotFalse($sitemap);
            $this->assertCount(2, $sitemap->url);
            $this->assertSame(url('/'), (string) $sitemap->url[0]?->loc);
            $this->assertSame(route('stars.show', $published), (string) $sitemap->url[1]?->loc);
            $this->assertSame('2026-12-28T10:00:00+00:00', (string) $sitemap->url[1]?->lastmod);
        }
    }

    #[Group('regression')]
    public function test_repeated_sitemap_requests_reuse_the_generated_xml(): void
    {
        Star::factory()->published()->create();
        $retrieved = 0;
        Star::retrieved(function () use (&$retrieved): void {
            $retrieved++;
        });

        $first = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
        $retrievedAfterGeneration = $retrieved;
        $second = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertSame(1, $retrievedAfterGeneration);
        $this->assertSame($retrievedAfterGeneration, $retrieved);
        $this->assertSame($first, $second);
    }

    #[Group('regression')]
    public function test_the_sitemap_has_its_own_public_rate_limit(): void
    {
        config()->set('stars.sitemap.rate_limit_per_minute', 1);

        $this->get('/sitemap.xml')->assertOk();
        $this->get('/sitemap.xml')->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_a_published_profile_describes_itself(): void
    {
        $star = Star::factory()->published()->create([
            'first_name' => 'Zoé',
            'name' => 'Martin',
            'description' => 'Plays </script><script>alert(1)</script> "detectives" & more.',
            'description_fr' => 'Interprète des détectives.',
            'image' => 'stars/zoe.webp',
        ]);
        $address = route('stars.show', $star);

        $html = (string) $this->get($address)->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)', $this->script($html));
        $data = $this->structuredData($html);

        $this->assertSame('ProfilePage', $data['@type']);
        $this->assertSame($star->published_at?->toAtomString(), $data['dateCreated']);
        $this->assertSame([
            '@type' => 'Person',
            'name' => 'Zoé Martin',
            'givenName' => 'Zoé',
            'familyName' => 'Martin',
            'url' => $address,
            'description' => $star->description,
            'image' => route('stars.portrait', $star),
        ], $data['mainEntity']);

        $french = $this->get($address, ['Accept-Language' => 'fr'])->getContent();
        $person = $this->structuredData((string) $french)['mainEntity'];
        $this->assertIsArray($person);
        $this->assertSame('Interprète des détectives.', $person['description']);
    }

    public function test_missing_facts_are_left_out(): void
    {
        $star = Star::factory()->published()->create(['description' => null, 'description_fr' => null, 'image' => null]);

        $person = $this->structuredData((string) $this->get(route('stars.show', $star))->getContent())['mainEntity'];

        $this->assertIsArray($person);
        $this->assertArrayNotHasKey('description', $person);
        $this->assertArrayNotHasKey('image', $person);
    }

    public function test_other_pages_have_no_structured_data(): void
    {
        $draft = Star::factory()->create();

        $this->get('/')->assertOk()->assertDontSee('ld+json', false);
        $this->actingAs($draft->author)->get(route('stars.show', $draft))->assertOk()->assertDontSee('ld+json', false);
    }

    private function script(string $html): string
    {
        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match));

        return $match[1];
    }

    /**
     * @return array<mixed>
     */
    private function structuredData(string $html): array
    {
        $data = json_decode($this->script($html), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);

        return $data;
    }
}
