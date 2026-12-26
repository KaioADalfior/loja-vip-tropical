@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Paginação">
        @if ($paginator->onFirstPage())
            <span class="pagination__item is-disabled" aria-disabled="true">
                <x-icon name="arrow-left" /><span class="visually-hidden">Anterior</span>
            </span>
        @else
            <a class="pagination__item" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                <x-icon name="arrow-left" /><span class="visually-hidden">Anterior</span>
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination__item is-gap" aria-hidden="true">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination__item is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination__item" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="pagination__item" href="{{ $paginator->nextPageUrl() }}" rel="next">
                <x-icon name="arrow-right" /><span class="visually-hidden">Próxima</span>
            </a>
        @else
            <span class="pagination__item is-disabled" aria-disabled="true">
                <x-icon name="arrow-right" /><span class="visually-hidden">Próxima</span>
            </span>
        @endif
    </nav>
@endif
