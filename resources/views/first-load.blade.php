{{-- Shown while the scripts load. The stylesheet hides it as soon as Vue has filled #app. --}}
@php
    $results = $page['props']['stars']['data'] ?? [];
    $stars = count($results);
    $hasLargePoster = $stars > 4 && array_filter(array_column($results, 'passages')) === [];
@endphp
<div class="first-load" aria-hidden="true">
    {{-- On a phone, the menu takes one more line, or two once logged in. --}}
    <div class="{{ auth()->check() ? 'h-34' : 'h-25' }} bg-velvet sm:h-16"></div>
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14">
        @if ($page['component'] === 'Stars/Show')
            <div class="grid items-start gap-8 md:grid-cols-2 md:gap-14">
                <div class="skeleton aspect-4/5 w-full"></div>
                <div class="md:py-6">
                    <div class="skeleton h-24 w-3/4 lg:h-36"></div>
                    <div class="skeleton mt-6 h-10 w-24 rounded-full"></div>
                    <div class="skeleton mt-8 h-40 w-full"></div>
                </div>
            </div>
        @elseif ($page['component'] === 'Dashboard/Index')
            <div class="skeleton h-10 w-64"></div>
            <div class="skeleton mt-3 h-6 w-full max-w-prose"></div>
            <div class="skeleton mt-8 h-58 w-full sm:h-12"></div>
            <div class="mt-6 divide-y divide-line border-y border-line">
                @for ($i = 0; $i < $stars; $i++)
                    <div class="grid grid-cols-[3rem_1fr] items-center gap-4 py-3 sm:px-3">
                        <div class="skeleton aspect-4/5 w-full"></div>
                        <div class="skeleton h-5 w-3/5"></div>
                    </div>
                @endfor
            </div>
        @else
            <div class="skeleton h-20 w-4/5 max-w-4xl sm:h-15"></div>
            <div class="skeleton mt-6 h-30 w-full sm:h-13.5"></div>
            <div class="skeleton mt-5 h-22 w-full max-w-xl sm:h-10"></div>
            <div class="skeleton mt-10 h-6 w-20"></div>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($results as $star)
                    <div @class(['col-span-2 row-span-2' => $loop->first && $hasLargePoster])>
                        <div class="skeleton aspect-4/5 w-full"></div>
                        {{-- The passage that SearchPassage.vue will show, unseen, to keep its room. --}}
                        @if ($passage = collect($star['passages'])->firstWhere('language', app()->getLocale()) ?? $star['passages'][0] ?? null)
                            <p class="search-passage invisible">@foreach ($passage['parts'] as ['text' => $text, 'marked' => $marked])<{{ $marked ? 'mark' : 'span' }}>{{ $text }}</{{ $marked ? 'mark' : 'span' }}>@endforeach</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
