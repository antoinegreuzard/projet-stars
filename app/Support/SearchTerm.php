<?php

namespace App\Support;

/**
 * One of the words that a visitor typed, separated by spaces. An apostrophe or a hyphen may cut it into several words.
 */
final readonly class SearchTerm
{
    /** A shorter word would match the beginning of too many others. */
    private const int LONG = 3;

    /**
     * @param  string  $text  The normalized form, compared with names
     * @param  list<string>  $words  Compared with biographies, where they must follow each other
     */
    public function __construct(
        public string $text,
        public array $words,
    ) {}

    public function isLong(): bool
    {
        return array_any($this->words, self::isLongWord(...));
    }

    /**
     * What the visitor types is text: "%" and "_" are not wildcards. To use with "escape '!'".
     */
    public function namePattern(): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $this->text).'%';
    }

    /**
     * To compare with SearchText::ofBiographies(). It only has letters, digits and spaces.
     */
    public function biographyPattern(): string
    {
        return '% '.implode(' ', $this->words).($this->endsWithLongWord() ? '%' : ' %');
    }

    /**
     * Where a biography matches, by the same rule as the pattern.
     *
     * @param  list<array{text: string, start: int, end: int}>  $words
     * @return list<array{start: int, end: int}>
     */
    public function findIn(array $words): array
    {
        $found = [];
        $last = count($this->words) - 1;

        for ($i = 0; $last >= 0 && $i + $last < count($words); $i++) {
            foreach ($this->words as $j => $expected) {
                $word = $words[$i + $j]['text'];

                if ($j === $last && $this->endsWithLongWord() ? ! str_starts_with($word, $expected) : $word !== $expected) {
                    continue 2;
                }
            }

            $found[] = ['start' => $words[$i]['start'], 'end' => $words[$i + $last]['end']];
        }

        return $found;
    }

    private function endsWithLongWord(): bool
    {
        return $this->words !== [] && self::isLongWord($this->words[count($this->words) - 1]);
    }

    private static function isLongWord(string $word): bool
    {
        return mb_strlen($word) >= self::LONG;
    }
}
