<?php

namespace App\Support;

use App\Models\Star;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Sitemap
{
    private const string CACHE_GENERATION_KEY = 'sitemap:generation';

    private const string CACHE_KEY_PREFIX = 'sitemap:xml:';

    private const string GENERATION_LOCK_KEY = 'sitemap:generation-lock';

    private const int GENERATION_LOCK_SECONDS = 300;

    private const int PROFILES_PER_BATCH = 500;

    /** A sitemap holds 50,000 addresses at most. The first one is the catalogue. */
    private const int MAX_PROFILES = 49_999;

    /**
     * Return null when another request is already generating the first cached copy.
     */
    public function content(): ?string
    {
        $generation = $this->generation();
        $content = Cache::get($this->contentKey($generation));

        if (is_string($content)) {
            return $content;
        }

        $lock = Cache::lock(self::GENERATION_LOCK_KEY, self::GENERATION_LOCK_SECONDS);

        if (! $lock->get()) {
            return null;
        }

        try {
            // A public profile may have changed while this request was waiting for the lock.
            $generation = $this->generation();
            $key = $this->contentKey($generation);
            $content = Cache::get($key);

            if (is_string($content)) {
                return $content;
            }

            $baseUrl = rtrim(config()->string('app.url'), '/');
            $stars = Star::query()
                ->published()
                ->select(['id', 'slug', 'updated_at'])
                ->lazyById(self::PROFILES_PER_BATCH)
                ->take(self::MAX_PROFILES);

            $content = view('sitemap', compact('baseUrl', 'stars'))->render();
            Cache::put($key, $content, config()->integer('stars.sitemap.cache_seconds'));

            return $content;
        } finally {
            $lock->release();
        }
    }

    /**
     * Move future requests to a fresh cache key. A generator racing this change can only populate the old key.
     */
    public function invalidate(): void
    {
        $generation = $this->generation();

        Cache::forever(self::CACHE_GENERATION_KEY, Str::random(32));
        Cache::forget($this->contentKey($generation));
    }

    private function generation(): string
    {
        $generation = Cache::get(self::CACHE_GENERATION_KEY);

        if (is_string($generation)) {
            return $generation;
        }

        Cache::add(self::CACHE_GENERATION_KEY, Str::random(32));
        $generation = Cache::get(self::CACHE_GENERATION_KEY);

        return is_string($generation) ? $generation : 'initial';
    }

    private function contentKey(string $generation): string
    {
        return self::CACHE_KEY_PREFIX.$generation;
    }
}
