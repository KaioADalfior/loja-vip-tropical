@props([
    'href' => null,
    'variant' => 'primary', // primary | secondary | dark | ghost | danger | outline (= secondary)
    'size' => 'md',         // sm | md | lg
    'icon' => null,
    'iconEnd' => null,
    'external' => false,
    'type' => 'button',
    'block' => false,
])
@php
    $variants = [
        'primary' => 'bg-ocean-600 text-white shadow-sm shadow-ocean-900/10 hover:bg-ocean-700 active:bg-ocean-800',
        'secondary' => 'bg-white text-ink-900 ring-1 ring-sand-300 hover:ring-ink-400 hover:bg-sand-50',
        'outline' => 'bg-white text-ink-900 ring-1 ring-sand-300 hover:ring-ink-400 hover:bg-sand-50',
        'ghost' => 'bg-white text-ink-900 ring-1 ring-sand-300 hover:ring-ink-400 hover:bg-sand-50',
        'dark' => 'bg-ink-900 text-white hover:bg-ink-800',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'link' => 'text-ocean-700 hover:text-ocean-800 px-0!',
    ];
    $sizes = [
        'sm' => 'h-9 px-3.5 text-sm gap-1.5 rounded-lg',
        'md' => 'h-11 px-5 text-sm gap-2 rounded-xl',
        'lg' => 'h-12 px-6 text-[15px] gap-2 rounded-xl',
    ];
    $iconSize = $size === 'sm' ? 'size-4' : 'size-[18px]';
    // "btn btn--*": estilos do painel (admin.css). As demais classes são do Tailwind (loja).
    $legacy = 'btn btn--'.($variant === 'secondary' ? 'ghost' : ($variant === 'dark' ? 'primary' : $variant)).' btn--'.$size;
    $classes = $legacy.' inline-flex shrink-0 items-center justify-center font-semibold whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ocean-500 disabled:pointer-events-none disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']).($block ? ' w-full' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }} @if ($external) target="_blank" rel="noopener noreferrer" @endif>
        @if ($icon)<x-icon :name="$icon" :class="'btn__icon '.$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconEnd)<x-icon :name="$iconEnd" :class="'btn__icon btn__icon--end '.$iconSize" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" :class="'btn__icon '.$iconSize" />@endif
        <span>{{ $slot }}</span>
        @if ($iconEnd)<x-icon :name="$iconEnd" :class="'btn__icon btn__icon--end '.$iconSize" />@endif
    </button>
@endif
