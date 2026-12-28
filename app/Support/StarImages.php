<?php

namespace App\Support;

use App\Models\Star;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Portraits are stored without their metadata, as a path and served through an authorized route. Older rows may hold a full URL.
 */
class StarImages
{
    public function bytes(UploadedFile $file): int
    {
        $bytes = $file->getSize();

        return $bytes !== false ? $bytes : throw new RuntimeException('The portrait size could not be read.');
    }

    public function store(UploadedFile $file): string
    {
        $path = 'stars/'.$file->hashName();
        $isStored = Storage::disk('public')->put($path, ImageMetadata::strip($file->getContent()));

        return $isStored ? $path : throw new RuntimeException('The portrait could not be stored.');
    }

    public function delete(?string $image): void
    {
        if ($image !== null && ! Str::isUrl($image)) {
            Storage::disk('public')->delete([$image, ...ReducedPortrait::copyPaths($image)]);
        }
    }

    public function url(Star $star): ?string
    {
        return $star->image === null || Str::isUrl($star->image)
            ? $star->image
            : route('stars.portrait', $star);
    }
}
