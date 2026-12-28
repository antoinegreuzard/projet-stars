<?php

namespace Tests\Unit;

use App\Support\SearchTerms;
use App\Support\SearchText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchTextTest extends TestCase
{
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function texts(): array
    {
        return [
            'accents and capitals' => ['Météo À LYON', ['meteo', 'a', 'lyon']],
            'accents as separate characters' => ["me\u{0301}te\u{0301}o", ['meteo']],
            'typographic apostrophe' => ['L’opéra', ['l', 'opera']],
            'simple apostrophe' => ["L'opéra", ['l', 'opera']],
            'apostrophe that counts as a letter' => ['Lʼopéra', ['l', 'opera']],
            'joined letters' => ['Cœur, Ægir, Straße', ['coeur', 'aegir', 'strasse']],
            'signs, tags and line breaks' => ["100 % <b>rock</b>\n& self-taught!", ['100', 'b', 'rock', 'b', 'self', 'taught']],
            'other alphabets' => ['Ελλάδα 東京', ['ελλαδα', '東京']],
            'signs only' => ['?! … %', []],
            'nothing' => ['', []],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('texts')]
    public function test_a_text_is_cut_into_words(string $text, array $expected): void
    {
        $this->assertSame($expected, array_column(SearchText::words($text), 'text'));
    }

    public function test_each_word_keeps_its_place_in_the_text(): void
    {
        $text = "« Écoutez l’e\u{0301}toile, cœur. »";

        $places = array_map(
            fn (array $word): string => mb_substr($text, $word['start'], $word['end'] - $word['start']),
            SearchText::words($text),
        );

        $this->assertSame(['Écoutez', 'l', "e\u{0301}toile", 'cœur'], $places);
    }

    public function test_every_apostrophe_has_the_same_form(): void
    {
        foreach (["O'Connor", 'O’Connor', 'O‘Connor', 'OʼConnor'] as $name) {
            $this->assertSame("o'connor", SearchText::normalize($name));
        }
    }

    public function test_the_biographies_stay_apart(): void
    {
        $this->assertSame(" the voice \n kids ", SearchText::ofBiographies('The voice.', 'Kids'));
        $this->assertSame(' kids ', SearchText::ofBiographies(null, 'Kids'));
        $this->assertNull(SearchText::ofBiographies('?!', null));
    }

    /**
     * @return array<string, array{string, list<string>, bool}>
     */
    public static function searches(): array
    {
        return [
            'beginning of a word' => ['Comed', ['% comed%'], true],
            'short words next to a long one' => ['comedian of tv', ['% comedian%', '% of %', '% tv %'], true],
            'short words alone' => ['a tv', ['% a %', '% tv %'], false],
            'apostrophe before a long word' => ['l’opéra', ['% l opera%'], true],
            'apostrophe before a short word' => ["d'or", ['% d or %'], false],
            'hyphen before a short word' => ['opera-tv', ['% opera tv %'], true],
            'the same word twice' => ['Rosa rosa', ['% rosa%'], true],
            'signs next to words' => ['« du rab ? »', ['% du %', '% rab%'], true],
        ];
    }

    /**
     * @param  list<string>  $patterns
     */
    #[DataProvider('searches')]
    public function test_a_search_becomes_patterns(string $search, array $patterns, bool $includeBiographies): void
    {
        $terms = SearchTerms::from($search);

        $this->assertSame($patterns, array_map(fn ($term) => $term->biographyPattern(), $terms->all));
        $this->assertSame($includeBiographies, $terms->includeBiographies);
    }

    public function test_a_search_made_of_signs_is_compared_with_names(): void
    {
        $terms = SearchTerms::from('% _');

        $this->assertSame(['%!%%', '%!_%'], array_map(fn ($term) => $term->namePattern(), $terms->all));
        $this->assertFalse($terms->includeBiographies);
        $this->assertSame([], $terms->all[0]->findIn(SearchText::words('Some words')));
    }
}
