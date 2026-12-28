<?php

namespace App\Support;

/**
 * Removes what a camera writes in a photo: place, date, device, thumbnail. The pixels are not encoded again.
 *
 * Two facts are written back alone: the orientation, without which a photo would lie on its side, and the mention of an
 * image made by an AI. GIF and BMP files come back unchanged: cameras do not write them.
 */
final class ImageMetadata
{
    private const string PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    /** In bytes, once decompressed. */
    private const int MAX_PNG_TEXT = 1024 * 1024;

    private const string EXIF_PREFIX = "Exif\0\0";

    private const string XMP_PREFIX = "http://ns.adobe.com/xap/1.0/\0";

    public static function strip(string $image): string
    {
        return match (true) {
            str_starts_with($image, "\xFF\xD8") => self::jpeg($image),
            str_starts_with($image, self::PNG_SIGNATURE) => self::png($image),
            str_starts_with($image, 'RIFF') && substr($image, 8, 4) === 'WEBP' => self::webp($image),
            default => $image,
        };
    }

    /**
     * The Exif orientation, from 1 (upright) to 8, of an image returned by strip().
     */
    public static function orientation(string $image): int
    {
        return preg_match('/MM\0\*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0([\x02-\x08])/', $image, $match) === 1
            ? ord($match[1])
            : 1;
    }

    /**
     * Whether the file may hold an animation, which a copy would stop.
     */
    public static function mayMove(string $image): bool
    {
        return match (true) {
            str_starts_with($image, 'GIF') => true,
            str_starts_with($image, self::PNG_SIGNATURE) => str_contains($image, 'acTL'),
            str_starts_with($image, 'RIFF') => str_contains($image, 'ANIM'),
            default => false,
        };
    }

    /**
     * Gives a WebP copy the colour profile and the mention of an AI of its original, which has been through strip().
     */
    public static function describe(string $webp, string $original): string
    {
        $profile = self::colourProfile($original);
        $xmp = self::aiMentionOnly($original);
        $size = getimagesizefromstring($webp);

        if (($profile === '' && $xmp === null) || $size === false) {
            return $webp;
        }

        $chunks = self::webpChunks($webp);

        if ($chunks[0][0] !== 'VP8X') {
            // The three bytes after the flags are reserved, then the sizes take three bytes each.
            $header = "\0\0\0\0".substr(pack('V', $size[0] - 1), 0, 3).substr(pack('V', $size[1] - 1), 0, 3);
            array_unshift($chunks, ['VP8X', $header]);
        }

        $flags = ord($chunks[0][1][0]);

        if ($profile !== '') {
            $flags |= 0x20;
            array_splice($chunks, 1, 0, [['ICCP', $profile]]);
        }

        if ($xmp !== null) {
            $flags |= 0x04;
            $chunks[] = ['XMP ', $xmp];
        }

        $chunks[0][1] = chr($flags).substr($chunks[0][1], 1);

        return self::webpFile($chunks);
    }

    private static function colourProfile(string $image): string
    {
        $profile = '';

        if (str_starts_with($image, "\xFF\xD8")) {
            // A long profile is cut into numbered segments, written in order.
            for ($position = 2; substr($image, $position, 1) === "\xFF" && substr($image, $position + 1, 1) !== "\xDA";) {
                $size = self::integer('n', $image, $position + 2);

                if (substr($image, $position + 1, 1) === "\xE2") {
                    $profile .= substr($image, $position + 18, max(0, $size - 16));
                }

                $position += $size + 2;
            }
        } elseif (str_starts_with($image, self::PNG_SIGNATURE)) {
            $position = strpos($image, 'iCCP');
            $content = $position === false ? '' : substr($image, $position + 4, self::integer('N', $image, $position - 4));
            $compressed = substr($content, (int) strpos($content, "\0") + 2);
            $profile = $content === '' ? '' : (string) @gzuncompress($compressed, self::MAX_PNG_TEXT);
        } elseif (str_starts_with($image, 'RIFF')) {
            foreach (self::webpChunks($image) as [$type, $content]) {
                $profile = $type === 'ICCP' ? $content : $profile;
            }
        }

        return $profile;
    }

    /**
     * The file ends at the end of the first image: phones add a second one, or a video, with their own metadata.
     */
    private static function jpeg(string $image): string
    {
        $kept = '';
        $exif = '';
        $removed = '';
        $position = 2;
        $length = strlen($image);

        while ($position + 4 <= $length && $image[$position] === "\xFF") {
            $marker = ord($image[$position + 1]);

            // A marker may be preceded by any number of filling bytes.
            if ($marker === 0xFF) {
                $position++;

                continue;
            }

            if ($marker === 0xD9) {
                break;
            }

            $size = self::integer('n', $image, $position + 2) + 2;
            $segment = substr($image, $position, $size);
            $content = substr($segment, 4);
            $position += $size;

            if (self::isJpegMetadata($marker, $content)) {
                $removed .= $content."\0";
                $exif = str_starts_with($content, self::EXIF_PREFIX) ? substr($content, 6) : $exif;

                continue;
            }

            // The JFIF header may end with a thumbnail of the photo before it was cropped: only its first fields are kept.
            $kept .= $marker === 0xE0 ? "\xFF\xE0\0\x10".str_pad(substr($content, 0, 12), 14, "\0") : $segment;

            // The compressed pixels follow, up to the next real marker.
            if ($marker === 0xDA) {
                $found = preg_match('/\xFF[^\x00\xFF\xD0-\xD7]/', $image, $match, PREG_OFFSET_CAPTURE, $position);
                $end = $found === 1 ? $match[0][1] : $length;
                $kept .= substr($image, $position, $end - $position);
                $position = $end;
            }
        }

        $added = '';
        $newExif = self::orientationOnly($exif);
        $newXmp = self::aiMentionOnly($removed);

        if ($newExif !== null) {
            $added .= self::jpegSegment(self::EXIF_PREFIX.$newExif);
        }

        if ($newXmp !== null) {
            $added .= self::jpegSegment(self::XMP_PREFIX.$newXmp);
        }

        // The JFIF header, when there is one, has to stay first.
        $header = str_starts_with($kept, "\xFF\xE0") ? self::integer('n', $kept, 2) + 2 : 0;

        return "\xFF\xD8".substr($kept, 0, $header).$added.substr($kept, $header)."\xFF\xD9";
    }

    /**
     * Only the segments that change the colours are kept, among those that applications define.
     */
    private static function isJpegMetadata(int $marker, string $content): bool
    {
        return match (true) {
            $marker === 0xE0 => ! str_starts_with($content, "JFIF\0"),
            $marker === 0xE2 => ! str_starts_with($content, "ICC_PROFILE\0"),
            $marker === 0xEE => ! str_starts_with($content, 'Adobe'),
            default => $marker === 0xFE || ($marker >= 0xE1 && $marker <= 0xEF),
        };
    }

    private static function jpegSegment(string $content): string
    {
        return "\xFF\xE1".pack('n', strlen($content) + 2).$content;
    }

    private static function png(string $image): string
    {
        $chunks = [];
        $exif = '';
        $removed = '';
        $textLeft = self::MAX_PNG_TEXT;
        $position = strlen(self::PNG_SIGNATURE);
        $length = strlen($image);

        while ($position + 12 <= $length) {
            $size = self::integer('N', $image, $position);
            $type = substr($image, $position + 4, 4);
            $content = substr($image, $position + 8, $size);

            if (in_array($type, ['eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME'], true)) {
                $text = self::pngText($type, $content, $textLeft);
                $textLeft -= strlen($text);
                $removed .= $content."\0".$text."\0";
                $exif = $type === 'eXIf' ? $content : $exif;
            } else {
                $chunks[] = substr($image, $position, $size + 12);
            }

            $position += $size + 12;

            if ($type === 'IEND') {
                break;
            }
        }

        $added = [];
        $newExif = self::orientationOnly($exif);
        $newXmp = self::aiMentionOnly($removed);

        if ($newExif !== null) {
            $added[] = self::pngChunk('eXIf', $newExif);
        }

        if ($newXmp !== null) {
            $added[] = self::pngChunk('iTXt', "XML:com.adobe.xmp\0\0\0\0\0".$newXmp);
        }

        // The first chunk describes the image and has to stay first.
        array_splice($chunks, 1, 0, $added);

        return self::PNG_SIGNATURE.implode('', $chunks);
    }

    /**
     * The text of a compressed chunk, or nothing. A small file can hold a huge text: the limit is for the whole image.
     */
    private static function pngText(string $type, string $content, int $limit): string
    {
        $pattern = match ($type) {
            'zTXt' => '/^[^\0]+\0\0/',
            'iTXt' => '/^[^\0]+\0\x01\0[^\0]*\0[^\0]*\0/',
            default => null,
        };

        if ($limit <= 0 || $pattern === null || preg_match($pattern, $content, $header) !== 1) {
            return '';
        }

        $inflate = inflate_init(ZLIB_ENCODING_DEFLATE);
        $text = '';

        // In small pieces, to stop soon after the limit.
        foreach (str_split(substr($content, strlen($header[0])), 256) as $piece) {
            $part = $inflate === false ? false : @inflate_add($inflate, $piece);

            if ($part === false) {
                break;
            }

            $text .= $part;

            if (strlen($text) >= $limit) {
                break;
            }
        }

        return $text;
    }

    private static function pngChunk(string $type, string $content): string
    {
        return pack('N', strlen($content)).$type.$content.pack('N', crc32($type.$content));
    }

    private static function webp(string $image): string
    {
        $chunks = [];
        $exif = '';
        $removed = '';

        foreach (self::webpChunks($image) as [$type, $content]) {
            if (in_array($type, ['VP8X', 'VP8 ', 'VP8L', 'ALPH', 'ANIM', 'ANMF', 'ICCP'], true)) {
                $chunks[] = [$type, $content];
            } else {
                $removed .= $content."\0";
                $exif = $type === 'EXIF' ? $content : $exif;
            }
        }

        // Metadata needs the extended header, which also announces it.
        if (($chunks[0][0] ?? '') === 'VP8X' && $chunks[0][1] !== '') {
            $newExif = self::orientationOnly(str_starts_with($exif, self::EXIF_PREFIX) ? substr($exif, 6) : $exif);
            $newXmp = self::aiMentionOnly($removed);
            $flags = ord($chunks[0][1][0]) & ~0x0C;

            if ($newExif !== null) {
                $flags |= 0x08;
                $chunks[] = ['EXIF', $newExif];
            }

            if ($newXmp !== null) {
                $flags |= 0x04;
                $chunks[] = ['XMP ', $newXmp];
            }

            $chunks[0][1] = chr($flags).substr($chunks[0][1], 1);
        }

        return self::webpFile($chunks);
    }

    /**
     * @return list<array{string, string}>
     */
    private static function webpChunks(string $image): array
    {
        $chunks = [];
        $position = 12;
        $length = min(strlen($image), self::integer('V', $image, 4) + 8);

        while ($position + 8 <= $length) {
            $size = self::integer('V', $image, $position + 4);
            $chunks[] = [substr($image, $position, 4), substr($image, $position + 8, $size)];
            $position += 8 + $size + $size % 2;
        }

        return $chunks;
    }

    /**
     * @param  list<array{string, string}>  $chunks
     */
    private static function webpFile(array $chunks): string
    {
        $body = 'WEBP';

        foreach ($chunks as [$type, $content]) {
            $body .= $type.pack('V', strlen($content)).$content.(strlen($content) % 2 === 1 ? "\0" : '');
        }

        return 'RIFF'.pack('V', strlen($body)).$body;
    }

    /**
     * A new Exif block with the orientation as its only field, or null when the photo is already upright.
     */
    private static function orientationOnly(string $exif): ?string
    {
        $isLittleEndian = str_starts_with($exif, 'II');
        [$short, $long] = $isLittleEndian ? ['v', 'V'] : ['n', 'N'];
        $directory = self::integer($long, $exif, 4);
        $fields = self::integer($short, $exif, $directory);

        for ($field = 0; $field < $fields; $field++) {
            $position = $directory + 2 + $field * 12;

            if ($position + 12 > strlen($exif)) {
                break;
            }

            if (self::integer($short, $exif, $position) === 0x0112) {
                $orientation = self::integer($short, $exif, $position + 8);

                return $orientation >= 2 && $orientation <= 8
                    ? "MM\0*".pack('NnnnNnnN', 8, 1, 0x0112, 3, 1, $orientation, 0, 0)
                    : null;
            }
        }

        return null;
    }

    private static function aiMentionOnly(string $metadata): ?string
    {
        $pattern = '#digitalsourcetype/(trainedAlgorithmicMedia|compositeWithTrainedAlgorithmicMedia)\b#';

        if (preg_match($pattern, $metadata, $match) !== 1) {
            return null;
        }

        return '<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">'
            .'<rdf:Description rdf:about="" xmlns:Iptc4xmpExt="http://iptc.org/std/Iptc4xmpExt/2008-02-29/" '
            .'Iptc4xmpExt:DigitalSourceType="http://cv.iptc.org/newscodes/digitalsourcetype/'.$match[1].'"/>'
            .'</rdf:RDF></x:xmpmeta>';
    }

    /**
     * Reads a number, or 0 past the end of a damaged file.
     *
     * @param  'n'|'N'|'v'|'V'  $format
     */
    private static function integer(string $format, string $data, int $position): int
    {
        $bytes = substr($data, $position, strtolower($format) === $format ? 2 : 4);

        if (strlen($bytes) < (strtolower($format) === $format ? 2 : 4)) {
            return 0;
        }

        $value = unpack($format, $bytes);

        return is_array($value) && is_int($value[1]) ? $value[1] : 0;
    }
}
