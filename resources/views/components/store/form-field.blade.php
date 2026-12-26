@props([
    'name',
    'label',
    'icon' => null,
    'hint' => null,
    'optional' => false,
])
{{-- Campo do formulário da loja: rótulo, ícone, mensagem de erro e dica. --}}
<div {{ $attributes->class(['form-field', 'has-error' => $errors->has($name)]) }}>
    <label for="{{ $name }}" class="form-field__label">
        {{ $label }} @if ($optional)<span class="form-field__optional">(opcional)</span>@endif
    </label>
    <div class="field">
        @if ($icon)<x-icon :name="$icon" class="field__icon" />@endif
        {{ $slot }}
    </div>
    @error($name)
        <p class="form-field__error" id="{{ $name }}-erro"><x-icon name="circle-alert" /> {{ $message }}</p>
    @enderror
    @if ($hint)
        <p class="form-field__hint" id="{{ $name }}-dica">{{ $hint }}</p>
    @endif
</div>
