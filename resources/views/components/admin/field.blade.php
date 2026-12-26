@props([
    'name',
    'label',
    'hint' => null,
    'required' => false,
    'for' => null,
])
@php $errorKey = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->class(['admin-field', 'has-error' => $errors->has($errorKey) || $errors->has($errorKey.'.*')]) }}>
    <label for="{{ $for ?? $name }}" class="admin-field__label">
        {{ $label }} @if ($required)<span class="admin-field__req" aria-hidden="true">*</span>@endif
    </label>
    {{ $slot }}
    @if ($hint)
        <p class="admin-field__hint" id="{{ $name }}-hint">{{ $hint }}</p>
    @endif
    @error($errorKey)
        <p class="admin-field__error" role="alert">{{ $message }}</p>
    @enderror
    @error($errorKey.'.*')
        <p class="admin-field__error" role="alert">{{ $message }}</p>
    @enderror
</div>
