@props(['activeClass' => '', 'idleClass' => ''])
@php
    $items = [
        ['route' => 'home', 'label' => 'Início', 'match' => 'home'],
        ['route' => 'products.index', 'label' => 'Produtos', 'match' => 'products.*'],
        ['route' => 'vip', 'label' => 'Planos VIP', 'match' => 'vip'],
        ['route' => 'topups.index', 'label' => 'Doar', 'match' => 'topups.*'],
        ['route' => 'info', 'label' => 'Informações', 'match' => 'info'],
    ];
@endphp
@foreach ($items as $item)
    @php $active = request()->routeIs($item['match']); @endphp
    <li>
        <a href="{{ route($item['route']) }}" {{ $attributes->class([$activeClass => $active, $idleClass => ! $active]) }} @if ($active) aria-current="page" @endif>
            {{ $item['label'] }}
        </a>
    </li>
@endforeach
