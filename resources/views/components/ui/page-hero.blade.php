@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
])
<section class="page-hero">
    <div class="page-hero__bg" aria-hidden="true"></div>
    <div class="container page-hero__inner" data-reveal>
        @if ($eyebrow)
            <span class="eyebrow">{{ $eyebrow }}</span>
        @endif
        <h1 class="page-hero__title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-hero__subtitle">{{ $subtitle }}</p>
        @endif
    </div>
</section>
