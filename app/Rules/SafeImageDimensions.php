<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

final class SafeImageDimensions implements ValidationRule
{
    public const int MAX_WIDTH = 4096;

    public const int MAX_HEIGHT = 4096;

    public const int MAX_PIXELS = 12_000_000;

    /**
     * @param  Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $dimensions = $value->dimensions();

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
