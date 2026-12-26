{{-- Paginação com links reais (funciona sem JavaScript). No catálogo, o Livewire troca de página sem recarregar. --}}
@php
    $live = $live ?? false;
    $pageName = $paginator->getPageName();
    $item = 'inline-flex h-10 min-w-10 items-center justify-center rounded-xl px-3 text-sm font-semibold transition';
@endphp
@if ($paginator->hasPages())
    <nav class="mt-10 flex items-center justify-center gap-1.5" aria-label="Paginação">
        @if ($paginator->onFirstPage())
            <span class="{{ $item }} text-ink-300" aria-disabled="true"><x-icon name="arrow-left" class="size-4" /><span class="sr-only">Anterior</span></span>
        @else
            <a class="{{ $item }} text-ink-700 ring-1 ring-sand-300 hover:bg-white" href="{{ $paginator->previousPageUrl() }}" rel="prev"
               @if ($live) wire:click.prevent="previousPage('{{ $pageName }}')" @endif>
                <x-icon name="arrow-left" class="size-4" /><span class="sr-only">Anterior</span>
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $item }} text-ink-400" aria-hidden="true">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="{{ $item }} bg-ink-900 text-white" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="{{ $item }} text-ink-700 hover:bg-white hover:ring-1 hover:ring-sand-300" href="{{ $url }}"
                           @if ($live) wire:click.prevent="gotoPage({{ $page }}, '{{ $pageName }}')" @endif>{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="{{ $item }} text-ink-700 ring-1 ring-sand-300 hover:bg-white" href="{{ $paginator->nextPageUrl() }}" rel="next"
               @if ($live) wire:click.prevent="nextPage('{{ $pageName }}')" @endif>
                <x-icon name="arrow-right" class="size-4" /><span class="sr-only">Próxima</span>
            </a>
        @else
            <span class="{{ $item }} text-ink-300" aria-disabled="true"><x-icon name="arrow-right" class="size-4" /><span class="sr-only">Próxima</span></span>
        @endif
    </nav>
@endif
