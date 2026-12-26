@props([
    'title' => null,
    'description' => null,
])
@php
    $pageTitle = $title ? $title.' · '.$store->name() : $store->name().' · Loja VIP';
    $pageDescription = $description ?? $store->get('short_description');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="theme-color" content="#0D0A16">
    <meta name="color-scheme" content="dark">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $store->name() }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ asset('images/brand/icon-512.png') }}">

    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/brand/favicon-48.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    @php $logoType = str_ends_with(strtolower(parse_url($store->logoUrl(), PHP_URL_PATH) ?? ''), '.png') ? 'image/png' : 'image/webp'; @endphp
    <link rel="preload" as="image" href="{{ $store->logoUrl() }}" type="{{ $logoType }}">

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>
    @vite(['resources/css/store.css', 'resources/js/store.js'])
</head>
<body class="store">
    <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

    @if ($store->isDemo())
        <x-store.demo-bar />
    @endif

    <x-store.header />

    @if (session('cart_added') || session('cart_error'))
        <div @class(['toast', 'toast--error' => session('cart_error')]) role="status" data-toast>
            <x-icon :name="session('cart_error') ? 'circle-alert' : 'circle-check'" />
            <span>{{ session('cart_error') ?? session('cart_added') }}</span>
            @if (session('cart_added') && ! request()->routeIs('cart.*'))
                <a href="{{ route('cart.show') }}" class="toast__link">Ver carrinho</a>
            @endif
            <button type="button" class="toast__close" data-toast-close aria-label="Fechar aviso"><x-icon name="x" /></button>
        </div>
    @endif

    <main id="conteudo" tabindex="-1">
        {{ $slot }}
    </main>

    <x-store.footer />
</body>
</html>
