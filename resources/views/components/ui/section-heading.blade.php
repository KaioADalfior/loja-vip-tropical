@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'titleId' => null,
    'center' => false,
])
<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $center]) }}>
    @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
    <h2 @if ($titleId) id="{{ $titleId }}" @endif class="mt-1 text-2xl font-extrabold tracking-tight text-ink-950 sm:text-3xl">{{ $title }}</h2>
    @if ($subtitle)<p class="mt-3 text-ink-600">{{ $subtitle }}</p>@endif
</div>
