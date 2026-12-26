<!DOCTYPE html>
<html lang="pt-BR" class="admin-scale">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Entrar · Painel · {{ $store->name() }}</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/brand/favicon-48.png') }}">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin admin-login">
    <div class="admin-login__bg" aria-hidden="true" style="--hero: url('{{ asset('images/banners/hero-praia-1440.webp') }}')"></div>

    <main class="admin-login__card">
        <span class="admin-login__logo"><img src="{{ $store->logoUrl() }}" alt="{{ $store->name() }}" width="175" height="126"></span>
        <span class="eyebrow">Painel administrativo</span>
        <h1 class="admin-login__title">Acesso restrito</h1>

        @if (session('status'))
            <div class="admin-alert admin-alert--success" role="status"><x-icon name="circle-check" /> <span>{{ session('status') }}</span></div>
        @endif

        <form method="POST" action="{{ route('admin.login.attempt') }}" class="admin-form" novalidate>
            @csrf
            <x-admin.field name="email" label="E-mail">
                <div class="field">
                    <x-icon name="user" class="field__icon" />
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" autofocus maxlength="160">
                </div>
            </x-admin.field>

            <x-admin.field name="password" label="Senha">
                <div class="field">
                    <x-icon name="lock" class="field__icon" />
                    <input type="password" id="password" name="password" required autocomplete="current-password" maxlength="200">
                </div>
            </x-admin.field>

            <x-ui.button type="submit" icon-end="arrow-right" class="admin-login__submit">Entrar</x-ui.button>
        </form>

        <p class="admin-login__note"><x-icon name="shield-check" /> Após {{ \App\Http\Controllers\Admin\AuthController::MAX_ATTEMPTS }} tentativas incorretas o acesso é bloqueado temporariamente.</p>
        <a href="{{ route('home') }}" class="admin-login__back"><x-icon name="arrow-left" /> Voltar para a loja</a>
    </main>
</body>
</html>
