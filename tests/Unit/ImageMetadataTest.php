<?php

namespace Tests\Unit;

use App\Support\ImageMetadata;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('regression')]
class ImageMetadataTest extends TestCase
{
    private const string AI_MENTION = 'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia';

    #[DataProvider('formats')]
    public function test_it_removes_the_place_and_keeps_the_pixels(string $format): void
    {
        $image = $this->image($format);
        $clean = ImageMetadata::strip($this->withMetadata($format, $image, $this->exif(1), 'Taken in SECRET'));

        $this->assertStringNotContainsString('SECRET', $clean);
        $this->assertStringNotContainsString('Exif', $clean);
        $this->assertSame($this->pixels($image), $this->pixels($clean));
        $this->assertSame($clean, ImageMetadata::strip($clean));
    }

    #[DataProvider('formats')]
    public function test_it_keeps_the_orientation_and_the_ai_mention(string $format): void
    {
        $image = $this->image($format);
        $clean = ImageMetadata::strip($this->withMetadata($format, $image, $this->exif(6), 'SECRET '.self::AI_MENTION));

        $this->assertStringNotContainsString('SECRET', $clean);
        $this->assertStringContainsString("\x01\x12\0\x03\0\0\0\x01\0\x06", $clean);
        $this->assertStringContainsString(self::AI_MENTION, $clean);
        $this->assertSame($this->pixels($image), $this->pixels($clean));
        $this->assertSame($clean, ImageMetadata::strip($clean));
    }

    #[DataProvider('formats')]
    public function test_a_damaged_file_does_not_stop_it(string $format): void
    {
        $image = $this->withMetadata($format, $this->image($format), $this->exif(6), 'SECRET');

        for ($length = 0; $length < strlen($image); $length += 7) {
            $this->assertLessThanOrEqual(strlen($image) + 100, strlen(ImageMetadata::strip(substr($image, 0, $length))));
        }
    }

    public function test_it_finds_the_ai_mention_in_compressed_png_text(): void
    {
        $image = $this->image('png');
        $text = (string) gzcompress('SECRET '.self::AI_MENTION);

        foreach (['iTXt' => "XML:com.adobe.xmp\0\x01\0\0\0", 'zTXt' => "XMP\0\0"] as $type => $header) {
            $clean = ImageMetadata::strip($this->withPngChunks($image, $type, [$header.$text]));

            $this->assertStringContainsString(self::AI_MENTION, $clean);
            $this->assertStringNotContainsString($text, $clean);
            $this->assertStringNotContainsString('SECRET', $clean);
            $this->assertSame($this->pixels($image), $this->pixels($clean));
        }
    }

    public function test_a_small_png_with_a_huge_text_does_not_fill_the_memory(): void
    {
        $image = $this->image('png');
        $bomb = "XMP\0\0".gzcompress(str_repeat('a', 20 * 1024 * 1024));
        $file = $this->withPngChunks($image, 'zTXt', array_fill(0, 50, $bomb));
        memory_reset_peak_usage();
        $before = memory_get_usage();

        $clean = ImageMetadata::strip($file);

        $this->assertLessThan(16 * 1024 * 1024, memory_get_peak_usage() - $before);
        $this->assertSame($this->pixels($image), $this->pixels($clean));
    }

    public function test_it_removes_the_thumbnail_of_the_jfif_header(): void
    {
        $image = $this->image('jpeg');
        $header = substr($image, 6, 12);
        $thumbnail = str_repeat('SECRET', 2);
        $photo = "\xFF\xD8\xFF\xE0".pack('n', 28).$header."\x02\x02".$thumbnail.substr($image, 20);
        $this->assertSame($this->pixels($image), $this->pixels($photo));

        $clean = ImageMetadata::strip($photo);

        $this->assertStringNotContainsString('SECRET', $clean);
        $this->assertStringStartsWith("\xFF\xD8\xFF\xE0\0\x10".$header."\0\0\xFF", $clean);
        $this->assertSame($this->pixels($image), $this->pixels($clean));
    }

    public function test_it_drops_what_follows_a_jpeg_image(): void
    {
        $clean = ImageMetadata::strip($this->image('jpeg').$this->withMetadata('jpeg', $this->image('jpeg'), $this->exif(1), 'SECRET'));

        $this->assertStringNotContainsString('SECRET', $clean);
        $this->assertStringEndsWith("\xFF\xD9", $clean);
    }

    public function test_other_formats_are_unchanged(): void
    {
        $this->assertSame($this->image('gif'), ImageMetadata::strip($this->image('gif')));
        $this->assertSame('', ImageMetadata::strip(''));
    }

    /**
     * @return list<array{string}>
     */
    public static function formats(): array
    {
        return [['jpeg'], ['png'], ['webp']];
    }

    private function image(string $format): string
    {
        $canvas = imagecreatetruecolor(40, 30);
        imagefilledrectangle($canvas, 5, 5, 20, 20, 0xFF8800);
        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($canvas),
            'png' => imagepng($canvas),
            'webp' => imagewebp($canvas),
            default => imagegif($canvas),
        };

        return (string) ob_get_clean();
    }

    /**
     * A little-endian block, as most phones write: the orientation, then the name of a place.
     */
    private function exif(int $orientation): string
    {
        return "II*\0".pack('VvvvVvvvvVVV', 8, 2, 0x0112, 3, 1, $orientation, 0, 0x010E, 2, 7, 38, 0)."SECRET\0";
    }

    private function withMetadata(string $format, string $image, string $exif, string $xmp): string
    {
        if ($format === 'jpeg') {
            $segment = fn (string $content): string => "\xFF\xE1".pack('n', strlen($content) + 2).$content;

            return substr($image, 0, 20).$segment("Exif\0\0".$exif).$segment("http://ns.adobe.com/xap/1.0/\0".$xmp).substr($image, 20);
        }

        if ($format === 'png') {
            $chunk = fn (string $type, string $content): string => pack('N', strlen($content)).$type.$content
                .pack('N', crc32($type.$content));

            return substr($image, 0, 33).$chunk('eXIf', $exif).$chunk('iTXt', "XML:com.adobe.xmp\0\0\0\0\0".$xmp).substr($image, 33);
        }

        $chunk = fn (string $type, string $content): string => $type.pack('V', strlen($content)).$content
            .(strlen($content) % 2 === 1 ? "\0" : '');
        $header = "\x0C\0\0\0".substr(pack('V', 39), 0, 3).substr(pack('V', 29), 0, 3);
        $frames = str_starts_with(substr($image, 12), 'VP8X') ? substr($image, 30) : substr($image, 12);
        $body = 'WEBP'.$chunk('VP8X', $header).$frames.$chunk('EXIF', $exif).$chunk('XMP ', $xmp);

        return 'RIFF'.pack('V', strlen($body)).$body;
    }

    /**
     * @param  list<string>  $contents
     */
    private function withPngChunks(string $image, string $type, array $contents): string
    {
        $chunks = array_map(fn (string $content): string => pack('N', strlen($content)).$type.$content
            .pack('N', crc32($type.$content)), $contents);

        return substr($image, 0, 33).implode('', $chunks).substr($image, 33);
    }

    /**
     * @return list<int|false>
     */
    private function pixels(string $image): array
    {
        $canvas = imagecreatefromstring($image);
        $this->assertNotFalse($canvas);
        $pixels = [];

        for ($x = 0; $x < imagesx($canvas); $x++) {
            for ($y = 0; $y < imagesy($canvas); $y++) {
                $pixels[] = imagecolorat($canvas, $x, $y);
            }
        }

        return $pixels;
    }
}
