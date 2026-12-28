<?php

namespace Tests\Feature;

use App\Enums\StarStatus;
use App\Models\Star;
use App\Support\ReducedPortrait;
use App\Support\StarImages;
use GdImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ReducedPortraitTest extends TestCase
{
    use RefreshDatabase;

    private const string AI_MENTION = 'http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_a_page_receives_a_smaller_webp_copy(): void
    {
        $original = $this->encode($this->photo(1200, 1500), 'jpeg');
        $star = $this->star($original);

        foreach ([160 => 200, 480 => 600, 960 => 1200] as $width => $height) {
            $response = $this->portrait($star, $width)->assertOk()->assertHeader('Content-Type', 'image/webp');
            $copy = $response->streamedContent();

            $this->assertSame([$width, $height], array_slice((array) getimagesizefromstring($copy), 0, 2));
            $this->assertLessThan(strlen($original), strlen($copy));
        }

        $this->assertSame($original, $this->portrait($star, null)->streamedContent());
        $this->assertSame($original, $this->portrait($star, 500)->streamedContent());
        $this->assertCount(4, Storage::disk('public')->files('stars'));
    }

    public function test_a_copy_follows_the_profile_visibility(): void
    {
        $star = $this->star($this->encode($this->photo(800, 1000), 'jpeg'));
        $tag = (string) $this->portrait($star, 480)->assertHeader('Cache-Control', 'no-cache, private')->headers->get('ETag');

        $this->assertNotSame($tag, $this->portrait($star, 160)->headers->get('ETag'));
        $this->portrait($star, 480, ['If-None-Match' => $tag])->assertStatus(304);

        $star->status = StarStatus::Draft;
        $star->save();

        $this->portrait($star, 480)->assertNotFound();
        $this->portrait($star, 480, ['If-None-Match' => $tag])->assertNotFound();
    }

    public function test_the_copies_are_deleted_with_the_portrait(): void
    {
        $star = $this->star($this->encode($this->photo(800, 1000), 'jpeg'));
        $this->portrait($star, 160);
        $this->portrait($star, 480);

        app(StarImages::class)->delete($star->image);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /**
     * The photo is red at the top left, green at the top right, blue at the bottom left and white at the bottom right.
     *
     * @param  list<string>  $corners  The same corners, once the photo is upright.
     */
    #[DataProvider('orientations')]
    public function test_a_copy_is_upright(int $orientation, array $corners): void
    {
        $exif = "Exif\0\0MM\0*".pack('NnnnNnnN', 8, 1, 0x0112, 3, 1, $orientation, 0, 0);
        $jpeg = $this->encode($this->photo(800, 400), 'jpeg');
        $star = $this->star("\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

        $copy = imagecreatefromstring($this->portrait($star, 160)->assertHeader('Content-Type', 'image/webp')->streamedContent());
        $this->assertInstanceOf(GdImage::class, $copy);
        [$right, $bottom] = [imagesx($copy) - 1, imagesy($copy) - 1];

        $this->assertSame([160, $orientation >= 5 ? 320 : 80], [$right + 1, $bottom + 1]);
        $this->assertSame($corners, [
            $this->colour($copy, 8, 8),
            $this->colour($copy, $right - 8, 8),
            $this->colour($copy, 8, $bottom - 8),
            $this->colour($copy, $right - 8, $bottom - 8),
        ]);
    }

    /**
     * @return array<string, array{int, list<string>}>
     */
    public static function orientations(): array
    {
        return [
            'upright' => [1, ['red', 'green', 'blue', 'white']],
            'mirrored' => [2, ['green', 'red', 'white', 'blue']],
            'upside down' => [3, ['white', 'blue', 'green', 'red']],
            'upside down and mirrored' => [4, ['blue', 'white', 'red', 'green']],
            'on its side and mirrored' => [5, ['red', 'blue', 'green', 'white']],
            'on its left side' => [6, ['blue', 'red', 'white', 'green']],
            'on its other side and mirrored' => [7, ['white', 'green', 'blue', 'red']],
            'on its right side' => [8, ['green', 'white', 'red', 'blue']],
        ];
    }

    #[DataProvider('formats')]
    public function test_a_copy_keeps_the_colours_and_the_mention_of_an_ai(string $format): void
    {
        $profile = str_repeat('A colour profile. ', 5000);
        $star = $this->star($this->withFacts($this->encode($this->photo(800, 1000), $format), $format, $profile));

        $copy = $this->portrait($star, 480)->assertHeader('Content-Type', 'image/webp')->streamedContent();

        $this->assertStringContainsString('ICCP'.pack('V', strlen($profile)).$profile, $copy);
        $this->assertStringContainsString(self::AI_MENTION, $copy);
        $this->assertStringNotContainsString('SECRET', $copy);
        $this->assertSame('VP8X', substr($copy, 12, 4));
        $this->assertSame(0x24, ord($copy[20]) & 0x2C);
        $this->assertSame([480, 600], array_slice((array) getimagesizefromstring($copy), 0, 2));
        $this->assertInstanceOf(GdImage::class, imagecreatefromstring($copy));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function formats(): array
    {
        return ['jpeg' => ['jpeg'], 'png' => ['png'], 'webp' => ['webp']];
    }

    public function test_a_copy_stays_transparent(): void
    {
        $image = $this->photo(800, 1000);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, 399, 499, (int) imagecolorallocatealpha($image, 0, 0, 0, 127));
        $star = $this->star($this->encode($image, 'png'));

        $copy = imagecreatefromstring($this->portrait($star, 160)->assertHeader('Content-Type', 'image/webp')->streamedContent());

        $this->assertInstanceOf(GdImage::class, $copy);
        $this->assertSame(127, imagecolorsforindex($copy, (int) imagecolorat($copy, 10, 10))['alpha']);
        $this->assertSame(0, imagecolorsforindex($copy, (int) imagecolorat($copy, 150, 190))['alpha']);
    }

    public function test_the_original_is_used_when_a_copy_would_not_help(): void
    {
        $small = $this->photo(40, 50);
        $moving = $this->encode($this->photo(800, 1000), 'gif');
        ob_start();
        imagewebp($small, null, 1);
        $tiny = (string) ob_get_clean();

        foreach ([$moving, $tiny, substr($this->encode($small, 'png'), 0, 60)] as $original) {
            $star = $this->star($original);

            $this->assertSame($original, $this->portrait($star, 480)->assertOk()->streamedContent());
            $this->assertSame($original, $this->portrait($star, 480)->assertOk()->streamedContent());
        }
    }

    public function test_the_original_is_used_while_the_server_is_busy(): void
    {
        $original = $this->encode($this->photo(800, 1000), 'jpeg');
        $star = $this->star($original);
        $this->freezeTime();
        $lock = Cache::lock('reduced-portrait', 30);
        $lock->get();

        // The wait advances the clock instead of sleeping.
        Sleep::fake(syncWithCarbon: true);
        $this->assertSame($original, $this->portrait($star, 160)->assertOk()->streamedContent());

        $lock->release();
        $this->portrait($star, 160)->assertHeader('Content-Type', 'image/webp');
    }

    #[Group('regression')]
    public function test_a_portrait_does_not_write_in_the_session(): void
    {
        config(['session.driver' => 'database']);
        $star = $this->star($this->encode($this->photo(800, 1000), 'jpeg'));
        $payload = fn (string $id): mixed => DB::table('sessions')->where('id', $id)->value('payload');
        $sessions = [];

        foreach (['page', 'portrait'] as $request) {
            $sessions[$request] = Str::random(40);
            DB::table('sessions')->insert([
                'id' => $sessions[$request],
                'payload' => base64_encode(serialize(['success' => 'Draft saved.', '_flash' => ['new' => ['success'], 'old' => []]])),
                'last_activity' => now()->timestamp,
            ]);
        }

        $before = $payload($sessions['portrait']);
        $this->assertSame($before, $payload($sessions['page']));

        $this->withCookie(config()->string('session.cookie'), $sessions['page'])->get('/')->assertOk();
        $this->withCookie(config()->string('session.cookie'), $sessions['portrait']);
        $this->portrait($star, 480)->assertOk();

        $this->assertNotSame($before, $payload($sessions['page']));
        $this->assertSame($before, $payload($sessions['portrait']));
    }

    public function test_the_pages_ask_for_the_widths_that_exist(): void
    {
        $script = (string) file_get_contents(resource_path('js/portraits.ts'));

        $this->assertStringContainsString('const widths = ['.implode(', ', ReducedPortrait::WIDTHS).']', $script);
    }

    private function star(string $image): Star
    {
        $path = 'stars/'.fake()->unique()->uuid();
        Storage::disk('public')->put($path, $image);

        return Star::factory()->published()->create(['image' => $path]);
    }

    /**
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    private function portrait(Star $star, ?int $width, array $headers = []): TestResponse
    {
        return $this->get(route('stars.portrait', ['star' => $star, 'width' => $width]), $headers);
    }

    /**
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    private function photo(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor($width, $height);
        $x = intdiv($width, 2);
        $y = intdiv($height, 2);
        imagefilledrectangle($image, 0, 0, $x - 1, $y - 1, 0xFF0000);
        imagefilledrectangle($image, $x, 0, $width, $y - 1, 0x00FF00);
        imagefilledrectangle($image, 0, $y, $x - 1, $height, 0x0000FF);
        imagefilledrectangle($image, $x, $y, $width, $height, 0xFFFFFF);

        return $image;
    }

    private function encode(GdImage $image, string $format): string
    {
        ob_start();
        match ($format) {
            'jpeg' => imagejpeg($image, null, 95),
            'png' => imagepng($image, null, 0),
            'gif' => imagegif($image),
            default => imagewebp($image, null, 100),
        };

        return (string) ob_get_clean();
    }

    private function colour(GdImage $image, int $x, int $y): string
    {
        $rgb = imagecolorsforindex($image, (int) imagecolorat($image, $x, $y));

        return match ([$rgb['red'] > 127, $rgb['green'] > 127, $rgb['blue'] > 127]) {
            [true, false, false] => 'red',
            [false, true, false] => 'green',
            [false, false, true] => 'blue',
            [true, true, true] => 'white',
            default => 'other',
        };
    }

    /**
     * Adds a colour profile, a mention of an AI and a private text to an image.
     */
    private function withFacts(string $image, string $format, string $profile): string
    {
        $text = 'SECRET '.self::AI_MENTION;

        if ($format === 'jpeg') {
            $segments = "\xFF\xFE".pack('n', strlen($text) + 2).$text;
            $parts = str_split($profile, 60000);

            foreach ($parts as $index => $part) {
                $segments .= "\xFF\xE2".pack('n', strlen($part) + 16)."ICC_PROFILE\0".chr($index + 1).chr(count($parts)).$part;
            }

            return "\xFF\xD8".$segments.substr($image, 2);
        }

        if ($format === 'png') {
            $chunk = fn (string $type, string $content): string => pack('N', strlen($content)).$type.$content.pack('N', crc32($type.$content));

            return substr($image, 0, 33)
                .$chunk('iCCP', "Profile\0\0".gzcompress($profile))
                .$chunk('tEXt', "Comment\0".$text)
                .substr($image, 33);
        }

        $chunk = fn (string $type, string $content): string => $type.pack('V', strlen($content)).$content.(strlen($content) % 2 === 1 ? "\0" : '');
        // The largest quality may still give a simple file: the extended header is written here.
        $pixels = substr($image, 12, 4) === 'VP8X' ? substr($image, 30) : substr($image, 12);
        $size = substr(pack('V', 799), 0, 3).substr(pack('V', 999), 0, 3);
        $body = 'WEBP'.$chunk('VP8X', "\x24\0\0\0".$size).$chunk('ICCP', $profile).$pixels.$chunk('XMP ', $text);

        return 'RIFF'.pack('V', strlen($body)).$body;
    }
}
