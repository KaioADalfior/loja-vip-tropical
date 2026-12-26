@props([
    'href' => null,
    'variant' => 'primary', // primary | ghost | outline
    'size' => 'md',         // sm | md | lg
    'icon' => null,
    'iconEnd' => null,
    'external' => false,
    'type' => 'button',
])
@php
    $classes = "btn btn--{$variant} btn--{$size}";
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}
       @if ($external) target="_blank" rel="noopener noreferrer" @endif>
        @if ($icon)<x-icon :name="$icon" class="btn__icon" />@endif
        <span>{{ $slot }}</span>
        @if ($iconEnd)<x-icon :name="$iconEnd" class="btn__icon btn__icon--end" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<x-icon :name="$icon" class="btn__icon" />@endif
        <span>{{ $slot }}</span>
        @if ($iconEnd)<x-icon :name="$iconEnd" class="btn__icon btn__icon--end" />@endif
    </button>
@endif
