<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user === null ? null : [
                    ...$user->only(['id', 'name', 'email', 'email_verified_at', 'role']),
                    'is_editor' => $user->isEditor(),
                ],
            ],
            'demo' => config()->boolean('demo.enabled') ? config('demo') : null,
            // Partial reloads need it too: the page they complete may date from before a change of language.
            'language' => Inertia::always(fn (): string => app()->getLocale()),
            'success' => fn () => $request->session()->get('success'),
            // The browser keeps the routes of the first page.
            ...($request->header('X-Inertia') === null ? ['ziggy' => fn (): array => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ]] : []),
        ];
    }
}
