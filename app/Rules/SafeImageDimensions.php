<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

final class SafeImageDimensions implements ValidationRule
{
    public const int MAX_WIDTH = 4096;

    public const int MAX_HEIGHT = 4096;

    /** The 4:3 photo of a 12-megapixel phone is 4032 x 3024, slightly over 12 million. */
    public const int MAX_PIXELS = 4096 * 3072;

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        // A damaged file causes a warning, which would become an error 500.
        $dimensions = @getimagesize($value->getPathname());

        if ($dimensions === false) {
            $fail('validation.dimensions')->translate();

            return;
        }

        [$width, $height] = $dimensions;

        if ($width < 1 || $height < 1) {
            $fail('validation.dimensions')->translate();

            return;
        }

        if (
            $width > self::MAX_WIDTH
            || $height > self::MAX_HEIGHT
            || $width > intdiv(self::MAX_PIXELS, $height)
        ) {
            $fail('validation.dimensions')->translate();
        }
    }
}
