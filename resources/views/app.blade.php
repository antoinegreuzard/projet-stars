<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @inertiaHead
    @empty(app(\Inertia\Ssr\SsrState::class)->response)
        <title inertia>{{ config('app.name', 'Laravel') }}</title>
    @endempty

    @isset($page['props']['structuredData'])
        {{-- Show.vue keeps it up to date after that. Contributors write these texts: "<" is encoded, so that none can close the script. --}}
        <script type="application/ld+json">{!! json_encode($page['props']['structuredData'], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endisset

    @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
</head>
<body class="font-sans antialiased">
@inertia
@includeWhen(in_array($page['component'], ['Stars/Index', 'Stars/Show', 'Dashboard/Index'], true), 'first-load')
</body>
</html>
