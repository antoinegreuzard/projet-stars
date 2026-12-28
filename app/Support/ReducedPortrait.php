<?php

namespace App\Support;

use GdImage;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Smaller WebP copies of the portraits, made the first time a page asks for them.
 */
final class ReducedPortrait
{
    /** In pixels. Keep the same list in resources/js/portraits.ts. */
    public const array WIDTHS = [160, 480, 960];

    private const int QUALITY = 80;

    /**
     * The path of the copy, or the path of the original when a copy would not help or cannot be made.
     */
    public function path(string $image, int $width): string
    {
        if (! in_array($width, self::WIDTHS, true)) {
            return $image;
        }

        $disk = Storage::disk('public');
        $copy = self::copyPath($image, $width);

        if (! $disk->exists($copy)) {
            try {
                // One at a time: a photo of 12 megapixels takes 50 MB once opened, and the server may have 512 MB.
                Cache::lock('reduced-portrait', 30)->block(5, fn () => $this->create($disk, $image, $width));
            } catch (LockTimeoutException) {
                return $image;
            }
        }

        // An empty copy means that the original has to be used.
        return $disk->exists($copy) && $disk->size($copy) > 0 ? $copy : $image;
    }

    /**
     * @return list<string>
     */
    public static function copyPaths(string $image): array
    {
        return array_map(fn (int $width): string => self::copyPath($image, $width), self::WIDTHS);
    }

    private static function copyPath(string $image, int $width): string
    {
        return "{$image}.{$width}.webp";
    }

    private function create(Filesystem $disk, string $image, int $width): void
    {
        $copy = self::copyPath($image, $width);

        // Another request may have made it during the wait.
        if ($disk->exists($copy)) {
            return;
        }

        $original = $disk->get($image);

        if ($original === null) {
            return;
        }

        $reduced = $this->reduce($original, $width);
        $disk->put($copy, $reduced !== null && strlen($reduced) < strlen($original) ? $reduced : '');

        // The portrait may have been replaced in the meantime.
        if (! $disk->exists($image)) {
            $disk->delete($copy);
        }
    }

    private function reduce(string $original, int $width): ?string
    {
        // Older portraits were stored with their metadata.
        $original = ImageMetadata::strip($original);

        if (ImageMetadata::mayMove($original)) {
            return null;
        }

        // A damaged file causes a warning, which would become an error 500.
        $source = @imagecreatefromstring($original);

        if ($source === false) {
            return null;
        }

        $orientation = ImageMetadata::orientation($original);
        $shownWidth = $orientation >= 5 ? imagesy($source) : imagesx($source);
        $scale = min(1, $width / $shownWidth);
        $reduced = $this->turnUpright($this->resize($source, $scale), $orientation);

        ob_start();
        $isEncoded = imagewebp($reduced, null, self::QUALITY);
        $webp = (string) ob_get_clean();

        return $isEncoded && $webp !== '' ? ImageMetadata::describe($webp, $original) : null;
    }

    private function resize(GdImage $source, float $scale): GdImage
    {
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $resized = imagecreatetruecolor($width, $height);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        return $resized;
    }

    /**
     * The orientations are those of the Exif standard. GD turns counterclockwise.
     */
    private function turnUpright(GdImage $image, int $orientation): GdImage
    {
        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($angle !== 0) {
            $turned = imagerotate($image, $angle, 0);
            $image = $turned !== false ? $turned : $image;
            imagesavealpha($image, true);
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }
}
