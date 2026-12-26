@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'align' => 'left',
    'as' => 'h2',
    'titleId' => null,
])
<header {{ $attributes->class(['section-heading', 'section-heading--center' => $align === 'center']) }}>
    @if ($eyebrow)
        <span class="eyebrow">{{ $eyebrow }}</span>
    @endif
    <{{ $as }} class="section-heading__title" @if ($titleId) id="{{ $titleId }}" @endif>{{ $title }}</{{ $as }}>
    @if ($subtitle)
        <p class="section-heading__subtitle">{{ $subtitle }}</p>
    @endif
</header>
