<?php

namespace App\Support;

use App\Enums\Language;
use App\Models\Star;

/**
 * The part of a biography that explains why a search found a profile.
 *
 * @phpstan-type Passage array{language: value-of<Language>, parts: list<array{text: string, marked: bool}>}
 */
final class SearchPassage
{
    /** Four or five lines under a poster on a phone. */
    private const int LENGTH = 100;

    /** What is kept before the match, to give it a context. */
    private const int BEFORE = 30;

    /**
     * One for each biography that explains the result, none if the name is enough.
     *
     * @return list<Passage>
     */
    public static function all(Star $star, SearchTerms $terms): array
    {
        if (! $terms->includeBiographies) {
            return [];
        }

        $missing = array_filter($terms->all, fn (SearchTerm $term): bool => ! str_contains($star->search_name, $term->text));
        $isLong = fn (SearchTerm $term): bool => $term->isLong();

        // A short word explains little: it only counts if there is nothing better in either biography.
        foreach ([array_filter($missing, $isLong), array_filter($missing, fn (SearchTerm $term): bool => ! $term->isLong())] as $explaining) {
            $passages = [];

            foreach ([[Language::English, $star->description], [Language::French, $star->description_fr]] as [$language, $biography]) {
                $parts = $explaining === [] ? [] : self::cut($biography ?? '', $explaining, $terms->all);

                if ($parts !== []) {
                    $passages[] = ['language' => $language->value, 'parts' => $parts];
                }
            }

            if ($passages !== []) {
                return $passages;
            }
        }

        return [];
    }

    /**
     * Around the first match of the terms that explain the result. All the terms are marked.
     *
     * @param  array<SearchTerm>  $explaining
     * @param  list<SearchTerm>  $all
     * @return list<array{text: string, marked: bool}>
     */
    private static function cut(string $biography, array $explaining, array $all): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $biography) ?? '');
        $words = SearchText::words($text);
        $matches = array_merge(...array_map(fn (SearchTerm $term): array => $term->findIn($words), array_values($explaining)));

        if ($matches === []) {
            return [];
        }

        usort($matches, fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        [$start, $end] = self::window($text, $matches[0]['start'], $matches[0]['end']);
        $marks = array_merge(...array_map(fn (SearchTerm $term): array => $term->findIn($words), $all));

        return self::split($text, $start, $end, $marks);
    }

    /**
     * Cuts between words, except in a word that is too long for the passage.
     *
     * @return array{int, int}
     */
    private static function window(string $text, int $matchStart, int $matchEnd): array
    {
        $length = mb_strlen($text);

        if ($length <= self::LENGTH) {
            return [0, $length];
        }

        // Without the two characters that show where the text is cut.
        $room = self::LENGTH - 2;
        $start = max(0, min($matchStart - self::BEFORE, $length - $room));

        if ($start > 0 && mb_substr($text, $start - 1, 1) !== ' ') {
            $space = mb_strpos($text, ' ', $start);
            $start = $space !== false && $space < $matchStart ? $space + 1 : $start;
        }

        $end = min($length, $start + $room);

        if ($end < $length && mb_substr($text, $end, 1) !== ' ') {
            $space = mb_strrpos(mb_substr($text, 0, $end), ' ');
            $end = $space !== false && $space >= $matchEnd ? $space : $end;
        }

        return [$start, $end];
    }

    /**
     * @param  list<array{start: int, end: int}>  $marks
     * @return list<array{text: string, marked: bool}>
     */
    private static function split(string $text, int $start, int $end, array $marks): array
    {
        usort($marks, fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        $parts = [];
        $position = $start;
        $add = function (int $to, bool $marked) use (&$parts, &$position, $text): void {
            if ($to > $position) {
                $parts[] = ['text' => mb_substr($text, $position, $to - $position), 'marked' => $marked];
                $position = $to;
            }
        };

        foreach ($marks as $mark) {
            $add(min($mark['start'], $end), false);
            $add(min($mark['end'], $end), true);
        }

        $add($end, false);

        return [
            ...($start > 0 ? [['text' => '…', 'marked' => false]] : []),
            ...$parts,
            ...($end < mb_strlen($text) ? [['text' => '…', 'marked' => false]] : []),
        ];
    }
}
