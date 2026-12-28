<?php

namespace App\Support;

/**
 * Codes to sign in without the phone. They are random and too long to guess, so a fast hash is enough to store them.
 */
final class RecoveryCodes
{
    public const int COUNT = 8;

    /** Without the characters that look alike. */
    private const string CHARACTERS = 'abcdefghjkmnpqrstuvwxyz23456789';

    /**
     * @return list<string>
     */
    public static function generate(): array
    {
        return array_map(fn (): string => implode('-', array_map(fn (): string => self::group(), range(1, 4))), range(1, self::COUNT));
    }

    /**
     * Spaces, dashes and capitals do not count: people type these codes from paper.
     */
    public static function hash(string $code): string
    {
        return hash('sha256', (string) preg_replace('/[^a-z0-9]/', '', strtolower($code)));
    }

    private static function group(): string
    {
        $group = '';

        for ($i = 0; $i < 4; $i++) {
            $group .= self::CHARACTERS[random_int(0, strlen(self::CHARACTERS) - 1)];
        }

        return $group;
    }
}
