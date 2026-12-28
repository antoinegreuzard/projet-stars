<?php

namespace App\Http\Controllers;

use App\Support\Sitemap;
use Illuminate\Http\Response;

/**
 * What search engines read before the pages.
 */
class SearchEngineController extends Controller
{
    public function robots(): Response
    {
        // An empty rule allows everything. The address of the sitemap has to be complete.
        return response("User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(Sitemap $sitemap): Response
    {
        $content = $sitemap->content();

        if ($content === null) {
            return response('', 503)->header('Retry-After', '5');
        }

        return response($content)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
