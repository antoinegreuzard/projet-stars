<?php

namespace App\Http\Middleware;

use App\Enums\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLanguage
{
    public const string COOKIE = 'language';

    /**
     * The choice made in this browser comes first, then the account, then the settings of the browser.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $chosen = $request->cookie(self::COOKIE);
        $language = (is_string($chosen) ? Language::tryFrom($chosen) : null)
            ?? $request->user()->locale
            ?? Language::tryFrom((string) $request->getPreferredLanguage(array_column(Language::cases(), 'value')))
            ?? Language::English;

        app()->setLocale($language->value);

        return $next($request);
    }
}
