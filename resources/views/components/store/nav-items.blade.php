@php
    $items = [
        ['route' => 'home', 'label' => 'Início', 'match' => 'home'],
        ['route' => 'products.index', 'label' => 'Produtos', 'match' => 'products.*'],
        ['route' => 'vip', 'label' => 'Planos VIP', 'match' => 'vip'],
        ['route' => 'info', 'label' => 'Informações', 'match' => 'info'],
    ];
@endphp
@foreach ($items as $item)
    @php $active = request()->routeIs($item['match']); @endphp
    <li>
        <a href="{{ route($item['route']) }}"
           {{ $attributes->class(['is-active' => $active]) }}
           @if ($active) aria-current="page" @endif>
            {{ $item['label'] }}
        </a>
    </li>
@endforeach
