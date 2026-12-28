<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

/**
 * The codes of an authenticator app: six digits that change every 30 seconds.
 */
final readonly class Authenticator
{
    private const int SECONDS_PER_STEP = 30;

    /** The clock of a phone may be slightly off: the codes before and after the current one are accepted. */
    private const int STEPS_AROUND = 1;

    public function __construct(private Google2FA $library) {}

    public function newKey(): string
    {
        return $this->library->generateSecretKey();
    }

    /**
     * The 30-second step of a correct code, or null. A code from the last accepted step, or an older one, is refused.
     */
    public function stepOf(string $code, string $key, int $lastStep = 0): ?int
    {
        $code = (string) preg_replace('/\s+/', '', $code);

        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return null;
        }

        // The library reads its own clock otherwise, which tests cannot move.
        $now = intdiv(now()->getTimestamp(), self::SECONDS_PER_STEP);
        $step = $this->library->verifyKeyNewer($key, $code, $lastStep, self::STEPS_AROUND, $now);

        return is_int($step) ? $step : null;
    }

    /**
     * The address of an image: the key must never go to a service that draws QR codes.
     */
    public function qrCode(User $user, string $key): string
    {
        $url = $this->library->getQRCodeUrl(config()->string('app.name'), $user->email, $key);
        $writer = new Writer(new ImageRenderer(new RendererStyle(size: 200, margin: 2), new SvgImageBackEnd));

        return 'data:image/svg+xml;base64,'.base64_encode($writer->writeString($url));
    }
}
