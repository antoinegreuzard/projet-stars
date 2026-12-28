<?php

namespace Tests\Feature;

use App\Enums\StarCategory;
use App\Models\Star;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $values
     */
    private function star(string $name, ?string $english = null, ?string $french = null, array $values = []): Star
    {
        return Star::factory()->published()->create([
            'first_name' => 'Test',
            'name' => $name,
            'description' => $english,
            'description_fr' => $french,
            ...$values,
        ]);
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return list<string>
     */
    private function found(string $search, array $parameters = [], string $path = '/'): array
    {
        $names = [];
        $this->get($path.'?'.http_build_query(['search' => $search, ...$parameters]))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$names): void {
                $names = array_column($page->toArray()['props']['stars']['data'], 'name');
            });

        return $names;
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function searches(): array
    {
        return [
            'word of the English biography' => ['comedian', true],
            'word of the French biography' => ['humoriste', true],
            'beginning of a word' => ['comed', true],
            'middle of a word' => ['median', false],
            'accents and capitals' => ['METEO', true],
            'word of the name and word of a biography' => ['weber comedian', true],
            'one word in each biography' => ['humoriste comedian', true],
            'one word that is nowhere' => ['weber comedian singer', false],
            'short word next to a long one' => ['un humoriste', true],
            'short word that only begins another' => ['hu humoriste', false],
            'short word alone' => ['un', false],
            'simple apostrophe' => ["l'opera", true],
            'typographic apostrophe' => ['l’opéra', true],
            'word after an apostrophe' => ['opera', true],
            'short word after an apostrophe' => ["d'or", false],
            'words split by a sign' => ['self-taught', true],
            'joined letters' => ['coeur', true],
            'signs around words' => ['« comedian & humoriste ? »', true],
            'signs only' => ['?', false],
            'wildcards' => ['com%dian', false],
            'end of a biography and start of the other' => ['voice-ancien', false],
        ];
    }

    #[DataProvider('searches')]
    public function test_it_searches_both_biographies_whatever_the_language(string $search, bool $expected): void
    {
        $this->star(
            'Weber',
            'A self-taught comedian (100 %), judge on The Voice',
            "Ancien présentateur météo,\nun humoriste de cœur à l’opéra, chef d’orchestre",
        );
        $this->star('Other', 'Someone else');

        foreach (['en', 'fr'] as $language) {
            $this->withHeader('Accept-Language', $language);
            $this->assertSame($expected ? ['Weber'] : [], $this->found($search));
        }
    }

    public function test_the_apostrophe_of_a_name_can_have_any_form(): void
    {
        $this->star('O’Connor');
        $this->star("O'Hara");

        foreach (["o'connor", 'o’connor'] as $search) {
            $this->assertSame(['O’Connor'], $this->found($search));
        }
        foreach (["o'hara", 'o’hara'] as $search) {
            $this->assertSame(["O'Hara"], $this->found($search));
        }
    }

    public function test_nothing_reveals_a_profile_that_is_not_published(): void
    {
        Star::factory()->create(['name' => 'Draft', 'description' => 'A secret comedian', 'category' => 'film']);
        Star::factory()->inReview()->create(['name' => 'Review', 'description_fr' => 'Un comedian secret', 'category' => 'film']);
        $this->star('Published', 'A comedian', null, ['category' => 'film']);

        foreach ([[], ['category' => 'film'], ['sort' => 'newest'], ['status' => 'draft'], ['scheduled' => 1]] as $parameters) {
            foreach (['comedian', 'secret', 'secret comedian', 'draft secret'] as $search) {
                $response = $this->get('/?'.http_build_query(['search' => $search, ...$parameters]))->assertOk();
                $expected = $search === 'comedian' && ! isset($parameters['status']) ? 1 : 0;
                $response->assertInertia(fn (Assert $page) => $page
                    ->has('stars.data', $expected)
                    ->where('stars.meta.total', $expected));
                $this->assertStringNotContainsString('A secret', (string) $response->getContent());
                $this->assertStringNotContainsString('comedian secret', (string) $response->getContent());
            }
        }
    }

    public function test_a_category_narrows_the_results(): void
    {
        $this->star('One', 'A comedian', null, ['category' => StarCategory::Stage]);
        $this->star('Two', 'A comedian', null, ['category' => StarCategory::Film]);

        $this->assertSame(['One'], $this->found('comedian', ['category' => 'stage']));
    }

    public function test_a_corrected_biography_counts_from_the_next_search(): void
    {
        $star = $this->star('Weber', 'A comedian');
        $star->update(['description' => 'A singer']);

        $this->assertSame([], $this->found('comedian'));
        $this->assertSame(['Weber'], $this->found('singer'));

        $star->update(['description' => null]);

        $this->assertNull($star->refresh()->search_text);
        $this->assertSame([], $this->found('singer'));
    }

    public function test_the_migration_makes_existing_biographies_searchable(): void
    {
        $star = $this->star('O’Connor', 'A comedian', 'À l’opéra');
        $none = $this->star('Silent');
        $migration = require database_path('migrations/2026_12_28_140000_add_search_text_to_stars_table.php');

        $migration->down();
        $this->assertArrayNotHasKey('search_text', $star->fresh()?->getAttributes() ?? []);
        // As the previous version saved it.
        DB::table('stars')->where('id', $star->id)->update(['search_name' => 'test o’connor', 'updated_at' => '2026-01-01 00:00:00']);
        $migration->up();

        $star->refresh();
        $this->assertSame("test o'connor", $star->search_name);
        $this->assertSame(" a comedian \n a l opera ", $star->search_text);
        $this->assertSame('2026-01-01', $star->updated_at?->toDateString());
        $this->assertNull($none->refresh()->search_text);
    }

    public function test_names_come_first_in_each_order_and_across_pages(): void
    {
        $this->star('Alba', 'Grows a rose', null, ['published_at' => now()->subDay()]);
        $this->star('Zola', 'A rose', null, ['published_at' => now()]);
        $this->star('Rose', 'A baker', null, ['published_at' => now()->subMonth()]);
        $this->star('Primrose', null, null, ['published_at' => now()->subYear()]);

        $this->assertSame(['Primrose', 'Rose', 'Alba', 'Zola'], $this->found('rose'));
        $this->assertSame(['Rose', 'Primrose', 'Zola', 'Alba'], $this->found('rose', ['sort' => 'newest']));
        $this->assertSame(['Primrose', 'Rose', 'Alba', 'Zola'], $this->found('rose ?'));
        // The name must match every word: nobody is called "rose baker".
        $this->assertSame(['Rose'], $this->found('rose baker'));
        $this->assertSame(['Primrose', 'Rose', 'Alba'], $this->found('rose', ['per_page' => 3]));
        $this->assertSame(['Zola'], $this->found('rose', ['per_page' => 3, 'page' => 2]));
        $this->assertSame(['Alba', 'Primrose', 'Rose', 'Zola'], $this->found(''));
        $this->assertSame(['Zola', 'Alba', 'Rose', 'Primrose'], $this->found('', ['sort' => 'newest']));
    }

    public function test_only_a_profile_found_by_its_biography_has_a_passage(): void
    {
        $this->star('Rose', 'A rose');
        $this->star('Weber', 'Grows roses', 'Cultive des roses');

        $this->get('/?search=rose')->assertInertia(fn (Assert $page) => $page
            ->where('stars.data.0.passages', [])
            ->has('stars.data.1.passages', 2)
            ->where('stars.data.1.passages.0', ['language' => 'en', 'parts' => [
                ['text' => 'Grows ', 'marked' => false],
                ['text' => 'roses', 'marked' => true],
            ]])
            ->missing('stars.data.1.search_text'));
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('stars.data.0.passages', [])
            ->where('stars.data.1.passages', []));
        $this->get('/stars/'.Star::query()->where('name', 'Weber')->sole()->slug)
            ->assertInertia(fn (Assert $page) => $page->missing('star.passages')->missing('star.search_text'));
    }

    public function test_the_first_load_keeps_the_room_of_the_passages(): void
    {
        foreach (range(1, 5) as $number) {
            $this->star("Star {$number}", $number === 5 ? 'A <i>comedian</i>' : 'A comedian', $number === 4 ? null : 'Un comedian');
        }

        $html = (string) $this->withHeader('Accept-Language', 'fr')->get('/?search=comedian')->getContent();

        $this->assertSame(4, substr_count($html, '<p class="search-passage invisible"><span>Un </span><mark>comedian</mark></p>'));
        $this->assertSame(1, substr_count($html, '<p class="search-passage invisible"><span>A </span><mark>comedian</mark></p>'));
        $this->assertStringNotContainsString('row-span-2', $html);

        $html = (string) $this->withHeader('Accept-Language', 'en')->get('/?search=comedian')->getContent();
        $this->assertStringContainsString('<span>A &lt;i&gt;</span><mark>comedian</mark><span>&lt;/i&gt;</span>', $html);

        $html = (string) $this->get('/?search=test')->getContent();
        $this->assertSame(1, substr_count($html, 'row-span-2'));
        $this->assertStringNotContainsString('search-passage', $html);
    }

    public function test_the_dashboard_searches_what_each_person_manages(): void
    {
        $contributor = User::factory()->create();
        Star::factory()->create(['name' => 'Mine', 'description' => 'A comedian', 'user_id' => $contributor]);
        Star::factory()->create(['name' => 'Theirs', 'description_fr' => 'Un comedian']);

        $this->actingAs($contributor);
        $this->assertSame(['Mine'], $this->found('comedian', path: '/dashboard'));
        $this->get('/dashboard?search=comedian')->assertInertia(fn (Assert $page) => $page
            ->missing('stars.data.0.passages')
            ->missing('stars.data.0.search_text'));

        $this->actingAs(User::factory()->editor()->create());
        $this->assertSame(['Mine', 'Theirs'], $this->found('comedian', path: '/dashboard'));

        Star::factory()->create(['name' => 'Alba', 'description' => 'Grows a rose']);
        Star::factory()->create(['name' => 'Rose', 'description' => null]);
        $this->assertSame(['Rose', 'Alba'], $this->found('rose', path: '/dashboard'));
    }

    public function test_the_scheduled_tab_keeps_the_nearest_date_first(): void
    {
        Star::factory()->scheduled('+2 days')->create(['name' => 'Rose', 'description' => null]);
        Star::factory()->scheduled('+1 day')->create(['name' => 'Weber', 'description' => 'Grows roses']);

        $this->actingAs(User::factory()->editor()->create());
        $this->assertSame(['Weber', 'Rose'], $this->found('rose', ['scheduled' => 1], '/dashboard'));
    }

    public function test_the_text_of_the_search_does_not_enter_the_history(): void
    {
        $contributor = User::factory()->create();
        $star = Star::factory()->create(['user_id' => $contributor]);

        $this->actingAs($contributor)->put("/dashboard/stars/{$star->slug}", [
            'first_name' => $star->first_name, 'name' => $star->name, 'category' => $star->category->value, 'description' => 'A comedian', 'description_fr' => '',
        ])->assertRedirect();

        $this->assertSame(['fields' => 'description'], $star->activities()->sole()->details);
    }

    #[Group('regression')]
    public function test_the_longest_korean_names_can_be_saved_and_found(): void
    {
        $star = Star::factory()->published()->create(['first_name' => str_repeat('한', 255), 'name' => str_repeat('글', 255)]);

        $this->assertSame(1531, mb_strlen($star->refresh()->search_name));
        $this->get('/?search='.urlencode('한한한'))
            ->assertInertia(fn (Assert $page) => $page->has('stars.data', 1));
    }
}
