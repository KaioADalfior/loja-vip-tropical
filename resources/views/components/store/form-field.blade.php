@props([
    'name',
    'label',
    'icon' => null,
    'hint' => null,
    'optional' => false,
])
{{-- Campo do formulário da loja: rótulo, ícone, mensagem de erro e dica. --}}
<div {{ $attributes->class(['form-field', 'has-error' => $errors->has($name)]) }}>
    <label for="{{ $name }}" class="label">
        {{ $label }} @if ($optional)<span class="font-normal text-ink-400">(opcional)</span>@endif
    </label>
    <div class="relative">
        @if ($icon)<x-icon :name="$icon" class="pointer-events-none absolute left-3.5 top-1/2 size-[18px] -translate-y-1/2 text-ink-400" />@endif
        {{ $slot }}
    </div>
    @error($name)
        <p class="field-error" id="{{ $name }}-erro"><x-icon name="circle-alert" class="size-3.5" /> {{ $message }}</p>
    @enderror
    @if ($hint)
        <p class="hint" id="{{ $name }}-dica">{{ $hint }}</p>
    @endif
</div>
