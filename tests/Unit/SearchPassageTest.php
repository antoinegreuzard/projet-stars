<?php

namespace Tests\Unit;

use App\Models\Star;
use App\Support\SearchPassage;
use App\Support\SearchTerms;
use App\Support\SearchText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchPassageTest extends TestCase
{
    /**
     * @return array<string, string> The passages by language, with the marked words in brackets
     */
    private function passages(string $search, ?string $english, ?string $french = null, string $name = 'Jonas Weber'): array
    {
        $star = new Star(['description' => $english, 'description_fr' => $french]);
        $star->search_name = SearchText::normalize($name);
        $passages = [];

        foreach (SearchPassage::all($star, SearchTerms::from($search)) as $passage) {
            $text = implode('', array_column($passage['parts'], 'text'));
            $this->assertLessThanOrEqual(100, mb_strlen($text));
            $passages[$passage['language']] = implode('', array_map(
                fn (array $part): string => $part['marked'] ? "[{$part['text']}]" : $part['text'],
                $passage['parts'],
            ));
        }

        return $passages;
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function shortTexts(): array
    {
        return [
            'beginning of a word' => ['comed', 'Became a comedian.', 'Became a [comedian].'],
            'every match' => ['rose', 'Rose, roses and prose.', '[Rose], [roses] and prose.'],
            'accents and apostrophes' => ["L'OPERA", 'À l’opéra', 'À [l’opéra]'],
            'accents as separate characters' => ['meteo', "La me\u{0301}te\u{0301}o", "La [me\u{0301}te\u{0301}o]"],
            'joined letters' => ['coeur', 'Un cœur.', 'Un [cœur].'],
            'tags stay text' => ['bold', '<b>bold</b> & "co"', '<b>[bold]</b> & "co"'],
            'line breaks' => ['comedian', "A\r\n\r\ncomedian\there", 'A [comedian] here'],
            'terms that overlap' => ["opera l'opera", 'À l’opéra', 'À [l’opéra]'],
            'short words next to a long one' => ['a comedian', 'Once a comedian', 'Once [a] [comedian]'],
        ];
    }

    #[DataProvider('shortTexts')]
    public function test_the_matching_words_are_marked(string $search, string $biography, string $expected): void
    {
        $this->assertSame(['en' => $expected], $this->passages($search, $biography));
    }

    public function test_a_long_biography_is_cut_between_words_around_the_first_match(): void
    {
        $before = str_repeat('before ', 60);
        $after = str_repeat(' after', 60);

        $this->assertSame(
            ['en' => '[comedian]'.str_repeat(' after', 15).'…'],
            $this->passages('comedian', "comedian{$after}"),
        );
        $this->assertSame(
            ['en' => '…before before before before [comedian]'.str_repeat(' after', 10).'…'],
            $this->passages('comedian', "{$before}comedian{$after} comedian"),
        );
        $this->assertSame(
            ['en' => '…'.str_repeat('before ', 12).'[comedian]'],
            $this->passages('comedian', "{$before}comedian"),
        );
    }

    public function test_a_word_longer_than_the_passage_is_cut(): void
    {
        $word = str_repeat('a', 300);

        $this->assertSame(['en' => 'Before ['.str_repeat('a', 91).']…'], $this->passages('aaa', "Before {$word} after"));
        $this->assertSame(['en' => '…'.str_repeat('a', 94).'-[end]'], $this->passages('end', "{$word}-end"));
    }

    public function test_the_passage_shows_the_first_long_word_rather_than_a_short_one(): void
    {
        $far = str_repeat(' word', 60);

        $this->assertStringContainsString('[comedian]', $this->passages('of comedian', "Queen of hearts{$far} comedian")['en']);
        $this->assertStringContainsString('[comedian]', $this->passages('television comedian', "A comedian{$far} television")['en']);
    }

    public function test_a_short_word_only_explains_a_result_when_nothing_else_does(): void
    {
        // "an" is also a French word: it does not explain why "actor" finds the profile.
        $this->assertSame(['en' => '[An] [actor]'], $this->passages('an actor', 'An actor', 'Pendant un an'));
        $this->assertSame(['fr' => 'À la [tv]'], $this->passages('weber tv', 'On screen', 'À la tv'));
    }

    public function test_each_biography_that_matches_has_its_passage(): void
    {
        $this->assertSame(
            ['en' => 'On [television]', 'fr' => 'À la [télévision]'],
            $this->passages('television', 'On television', 'À la télévision'),
        );
        $this->assertSame(['fr' => 'Un [humoriste]'], $this->passages('humoriste', 'A comedian', 'Un humoriste'));
    }

    public function test_a_name_needs_no_explanation(): void
    {
        $this->assertSame([], $this->passages('weber', 'Jonas Weber is a comedian'));
        $this->assertSame([], $this->passages('weber ?', 'Jonas Weber is a comedian'));
        $this->assertSame([], $this->passages('tv', 'On tv'));
        $this->assertSame([], $this->passages('', 'On tv'));
        $this->assertSame(['en' => 'Jonas [Weber] is a [comedian]'], $this->passages('weber comedian', 'Jonas Weber is a comedian'));
    }
}
