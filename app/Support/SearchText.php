<?php

namespace App\Support;

use Illuminate\Support\Str;
use Normalizer;

/**
 * The form in which names are compared: without accents or capitals, whatever the database does with them.
 */
final class SearchText
{
    public static function normalize(string $text): string
    {
        $decomposed = Normalizer::normalize($text, Normalizer::FORM_D);

        return Str::lower(preg_replace('/\p{Mn}+/u', '', $decomposed === false ? $text : $decomposed) ?? $text);
    }
}
