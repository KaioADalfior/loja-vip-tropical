@props([
    'stage',
    'count' => 3,
    'label' => 'Conteúdo em desenvolvimento',
])
{{-- Bloco estrutural temporário: indica onde o conteúdo de uma etapa futura será inserido. --}}
@php $cols = $count % 4 === 0 ? 4 : ($count % 3 === 0 ? 3 : min($count, 4)); @endphp
<div {{ $attributes->class('stage-grid') }} style="--cols: {{ $cols }}">
    @for ($i = 0; $i < $count; $i++)
        <div class="stage-card" aria-hidden="{{ $i > 0 ? 'true' : 'false' }}">
            <span class="stage-card__tag">Etapa {{ $stage }}</span>
            <span class="stage-card__line stage-card__line--lg"></span>
            <span class="stage-card__line"></span>
            <span class="stage-card__line stage-card__line--sm"></span>
            @if ($i === 0)
                <span class="visually-hidden">{{ $label }} — Etapa {{ $stage }}</span>
            @endif
        </div>
    @endfor
</div>
