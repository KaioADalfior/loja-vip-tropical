{{-- Páginas de erro: independentes do banco e do Vite (funcionam mesmo com o site com problema)
     e nunca mostram detalhes internos. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="light">
    <title>@yield('code') · {{ config('store.name', config('app.name')) }}</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/brand/favicon-48.png') }}">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html,body{margin:0;min-height:100%}
        body{display:grid;place-items:center;min-height:100vh;padding:24px 16px;font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#18323a;background:linear-gradient(180deg,#eef7fc,#fdfbf7 55%)}
        main{width:100%;max-width:520px;text-align:center}
        .logo{display:grid;place-items:center;width:88px;height:68px;margin:0 auto 32px;border-radius:18px;background:#18323a}
        .logo img{display:block;width:62px;height:auto}
        .code{margin:0;font-size:clamp(4rem,14vw,6.5rem);font-weight:800;line-height:1;letter-spacing:-.02em;color:#1383b9}
        h1{margin:16px 0 8px;font-size:clamp(1.25rem,4vw,1.6rem);font-weight:800;letter-spacing:-.01em}
        p{margin:0 auto;max-width:42ch;line-height:1.6;color:#4a6a71}
        .actions{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:28px}
        a{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 22px;font-weight:600;font-size:.95rem;text-decoration:none;border-radius:12px;transition:background-color .2s}
        .primary{color:#fff;background:#1383b9}.primary:hover{background:#0f6b98}
        .ghost{color:#18323a;background:#fff;box-shadow:inset 0 0 0 1px #e1ceb5}.ghost:hover{background:#f8f2e8}
        a:focus-visible{outline:2px solid #2b93c7;outline-offset:3px}
    </style>
</head>
<body>
    <main>
        <span class="logo"><img src="{{ asset('images/brand/logo-tropical.png') }}" alt="{{ config('store.name', config('app.name')) }}" width="175" height="126"></span>
        <p class="code" aria-hidden="true">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            @if (request()->is(config('store.admin_path', 'painel').'*') && auth('admin')->check())
                <a href="{{ route('admin.dashboard') }}" class="primary">Voltar ao painel</a>
            @else
                <a href="{{ url('/') }}" class="primary">Voltar ao início</a>
            @endif
            @hasSection('secondary')
                @yield('secondary')
            @endif
        </div>
    </main>
</body>
</html>
