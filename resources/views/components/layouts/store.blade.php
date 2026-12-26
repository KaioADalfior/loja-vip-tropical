@props([
    'title' => null,
    'description' => null,
])
@php
    $pageTitle = $title ? $title.' · '.$store->name() : $store->name().' · Loja VIP';
    $pageDescription = $description ?? $store->get('short_description');
@endphp
<!DOCTYPE html>
<html lang="pt-BR" class="scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="theme-color" content="#FDFBF7">
    <meta name="color-scheme" content="light">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $store->name() }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ asset('images/brand/icon-512.png') }}">

    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/brand/favicon-48.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="store flex min-h-screen flex-col">
    <a href="#conteudo" class="sr-only z-50 rounded-lg bg-ink-900 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Pular para o conteúdo</a>

    @if ($store->isDemo())
        <x-store.demo-bar />
    @endif

    <x-store.header />

    <main id="conteudo" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

    <x-store.footer />

    {{-- Avisos (toast) --}}
    <div class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4 sm:bottom-6 sm:items-end sm:px-6" data-toasts aria-live="polite">
        @if (session('cart_added') || session('cart_error') || session('notice'))
            <x-store.toast :type="session('cart_error') ? 'error' : 'success'" :link="session('cart_added') && ! request()->routeIs('cart.*')" data-toast>
                {{ session('cart_error') ?? session('cart_added') ?? session('notice') }}
            </x-store.toast>
        @endif
    </div>
    <template id="toast-success"><x-store.toast type="success" link>&nbsp;</x-store.toast></template>
    <template id="toast-error"><x-store.toast type="error">&nbsp;</x-store.toast></template>

    @livewireScripts
</body>
</html>
