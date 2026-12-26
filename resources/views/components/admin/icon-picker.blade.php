@props(['name' => 'icon', 'value' => null, 'options' => null])
@php
    $options ??= \App\View\Components\Icon::choices();
    $current = old($name, $value);
@endphp
<div class="icon-picker" role="radiogroup" aria-label="Ícone">
    @foreach ($options as $icon)
        <label class="icon-picker__item" title="{{ \App\View\Components\Icon::label($icon) }}">
            <input type="radio" name="{{ $name }}" value="{{ $icon }}" @checked($current === $icon)>
            <x-icon :name="$icon" />
            <span class="visually-hidden">{{ \App\View\Components\Icon::label($icon) }}</span>
        </label>
    @endforeach
</div>
