@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
])
{{-- Cabeçalho das páginas internas --}}
<section class="border-b border-sand-200 bg-gradient-to-b from-ocean-50/70 to-sand-50">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16">
        @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-ink-950 sm:text-5xl">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-4 max-w-2xl text-base leading-7 text-ink-600 sm:text-lg">{{ $subtitle }}</p>@endif
        {{ $slot }}
    </div>
</section>
