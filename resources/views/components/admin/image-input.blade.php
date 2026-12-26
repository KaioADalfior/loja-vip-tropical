@props([
    'name' => 'image',
    'current' => null,      // URL da imagem atual
    'removable' => false,
    'accept' => 'image/jpeg,image/png,image/webp',
    'wide' => false,
    'contain' => false,   // mostra a imagem inteira (ex.: logo)
])
<div @class(['image-input', 'image-input--wide' => $wide, 'image-input--contain' => $contain]) data-image-input>
    <div class="image-input__preview">
        <img @if ($current) src="{{ $current }}" @else hidden @endif alt="" data-image-preview>
        <span class="image-input__empty" data-image-empty @if ($current) hidden @endif>
            <x-icon name="image" /> Nenhuma imagem
        </span>
    </div>
    <div class="image-input__controls">
        <label class="btn btn--ghost btn--sm image-input__pick">
            <x-icon name="upload" class="btn__icon" />
            <span>{{ $current ? 'Trocar imagem' : 'Escolher imagem' }}</span>
            <input type="file" name="{{ $name }}" id="{{ $name }}" accept="{{ $accept }}" data-image-file>
        </label>
        @if ($removable && $current)
            <label class="admin-check">
                <input type="hidden" name="remove_{{ $name }}" value="0">
                <input type="checkbox" name="remove_{{ $name }}" value="1"> Remover imagem atual
            </label>
        @endif
    </div>
</div>
