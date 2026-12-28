{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ $baseUrl }}{{ route('home', absolute: false) }}</loc>
    </url>
@foreach ($stars as $star)
    <url>
        <loc>{{ $baseUrl }}{{ route('stars.show', $star, absolute: false) }}</loc>
@if ($star->updated_at !== null)
        <lastmod>{{ $star->updated_at->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
</urlset>
