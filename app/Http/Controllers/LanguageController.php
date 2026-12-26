<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Http\Middleware\SetLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['language' => ['required', Rule::enum(Language::class)]]);
        $language = Language::from($request->string('language')->toString());

        // The demo accounts are shared: one visitor must not choose for the others.
        if (! config()->boolean('demo.enabled')) {
            $request->user()?->update(['locale' => $language]);
        }

        return back()->withCookie(cookie()->forever(SetLanguage::COOKIE, $language->value));
    }
}
