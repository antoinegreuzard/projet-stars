<?php

namespace App\Support;

/**
 * What a visitor typed. The query and the passages both read it here, so they agree on what matches.
 */
final readonly class SearchTerms
{
    /**
     * @param  list<SearchTerm>  $all
     * @param  bool  $includeBiographies  Short words alone would match almost everyone: they are only searched in the names
     */
    private function __construct(
        public array $all,
        public bool $includeBiographies,
    ) {}

    public static function from(?string $search): self
    {
        $texts = preg_split('/\s+/u', SearchText::normalize($search ?? ''), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = array_map(
            fn (string $text): SearchTerm => new SearchTerm($text, array_column(SearchText::words($text), 'text')),
            array_values(array_unique($texts)),
        );

        if (! array_any($terms, fn (SearchTerm $term): bool => $term->isLong())) {
            return new self($terms, false);
        }

        // Next to words, a sign is punctuation: "du rab ?", "rock & roll".
        return new self(array_values(array_filter($terms, fn (SearchTerm $term): bool => $term->words !== [])), true);
    }
}
