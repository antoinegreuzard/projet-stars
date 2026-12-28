<?php

namespace App\Http\Controllers;

use App\Models\Star;
use Illuminate\Http\Response;

/**
 * What search engines read before the pages.
 */
class SearchEngineController extends Controller
{
    /** A sitemap holds 50,000 addresses at most. The first one is the catalogue. */
    private const int MAX_PROFILES = 49_999;

    public function robots(): Response
    {
        // An empty rule allows everything. The address of the sitemap has to be complete.
        return response("User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', [
                'stars' => Star::query()
                    ->published()
                    ->select(['id', 'slug', 'updated_at'])
                    ->orderBy('id')
                    ->limit(self::MAX_PROFILES)
                    ->get(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
