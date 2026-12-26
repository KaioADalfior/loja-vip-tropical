@props(['color' => 'ocean', 'icon' => null])
@php
    $colors = [
        'ocean' => 'bg-ocean-50 text-ocean-700 ring-ocean-100',
        'sand' => 'bg-sand-100 text-bark-600 ring-sand-200',
        'palm' => 'bg-palm-50 text-palm-700 ring-palm-100',
        'red' => 'bg-red-50 text-red-700 ring-red-100',
        'ink' => 'bg-ink-900 text-white ring-ink-900',
        'white' => 'bg-white/95 text-ocean-700 ring-black/5 shadow-sm',
    ];
@endphp
<span {{ $attributes->class('inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset '.($colors[$color] ?? $colors['ocean'])) }}>
    @if ($icon)<x-icon :name="$icon" class="size-3.5" />@endif{{ $slot }}
</span>
