<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @inertiaHead
    @empty(app(\Inertia\Ssr\SsrState::class)->response)
        <title inertia>{{ config('app.name', 'Laravel') }}</title>
    @endempty

    @routes(null, \Illuminate\Support\Facades\Vite::cspNonce())
    @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
</head>
<body class="font-sans antialiased">
@inertia
@includeWhen(in_array($page['component'], ['Stars/Index', 'Stars/Show', 'Dashboard/Index'], true), 'first-load')
</body>
</html>
