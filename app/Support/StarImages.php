<?php

namespace App\Support;

use App\Models\Star;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Portraits are stored as a path on the public disk. Older rows, and the seeds, may hold a full URL.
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
        $path = $file->store('stars', 'public');

        return $path !== false ? $path : throw new RuntimeException('The portrait could not be stored.');
    }

    public function delete(?string $image): void
    {
        if ($image !== null && ! Str::isUrl($image)) {
            Storage::disk('public')->delete($image);
        }
    }

    public function url(Star $star): ?string
    {
        return $star->image === null || Str::isUrl($star->image)
            ? $star->image
            : Storage::disk('public')->url($star->image);
    }
}
