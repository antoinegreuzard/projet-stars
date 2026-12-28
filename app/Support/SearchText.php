<?php

namespace App\Support;

use Illuminate\Support\Str;
use Normalizer;

/**
 * The form in which texts are compared: without accents or capitals, whatever the database does with them.
 */
final class SearchText
{
    public static function normalize(string $text): string
    {
        // Phones write "O’Connor", keyboards "O'Connor".
        $text = strtr($text, ['’' => "'", '‘' => "'", 'ʼ' => "'"]);
        $decomposed = Normalizer::normalize($text, Normalizer::FORM_D);

        return Str::lower(preg_replace('/\p{Mn}+/u', '', $decomposed === false ? $text : $decomposed) ?? $text);
    }

    /**
     * The words of a text, made of letters and digits, with their place in it, counted in characters.
     *
     * @return list<array{text: string, start: int, end: int}>
     */
    public static function words(string $text): array
    {
        // This apostrophe counts as a letter in Unicode, but separates words like the others.
        $text = strtr($text, ['ʼ' => "'"]);
        // An accent may be a character of its own, after its letter.
        preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\p{M}]*/u', $text, $matches, PREG_OFFSET_CAPTURE);
        $words = [];
        $bytes = 0;
        $characters = 0;

        foreach ($matches[0] as [$word, $offset]) {
            $start = $characters + mb_strlen(substr($text, $bytes, $offset - $bytes));
            $characters = $start + mb_strlen($word);
            $bytes = $offset + strlen($word);
            $words[] = [
                'text' => strtr(self::normalize($word), ['œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss']),
                'start' => $start,
                'end' => $characters,
            ];
        }

        return $words;
    }

    /**
     * The words of the biographies, each between two spaces: "% opera%" finds the beginning of a word, "% de %" a whole one.
     * The line break keeps the end of a biography apart from the start of the other.
     */
    public static function ofBiographies(?string ...$biographies): ?string
    {
        $texts = [];

        foreach ($biographies as $biography) {
            $words = array_column(self::words($biography ?? ''), 'text');

            if ($words !== []) {
                $texts[] = ' '.implode(' ', $words).' ';
            }
        }

        return $texts === [] ? null : implode("\n", $texts);
    }
}
