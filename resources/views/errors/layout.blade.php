{{-- Páginas de erro: independentes do banco e do Vite (funcionam mesmo com o site com problema)
     e nunca mostram detalhes internos. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="dark">
    <title>@yield('code') · {{ config('store.name', config('app.name')) }}</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('images/brand/favicon-48.png') }}">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html,body{margin:0;min-height:100%}
        body{display:grid;place-items:center;min-height:100vh;padding:24px 16px;font-family:Poppins,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#fbf7ff;background:radial-gradient(60% 50% at 50% 0%,rgba(255,106,43,.22),transparent 70%),radial-gradient(50% 50% at 100% 100%,rgba(255,61,127,.14),transparent 70%),#0d0a16}
        main{width:100%;max-width:520px;text-align:center}
        img{display:block;width:150px;height:auto;margin:0 auto 32px;opacity:.95}
        .code{margin:0;font-size:clamp(4rem,14vw,6.5rem);font-weight:800;line-height:1;letter-spacing:.02em;color:transparent;-webkit-text-stroke:2px #ff6a2b}
        h1{margin:16px 0 8px;font-size:clamp(1.25rem,4vw,1.6rem);font-weight:700}
        p{margin:0 auto;max-width:42ch;line-height:1.6;color:#bcb1cf}
        .actions{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:28px}
        a{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 22px;font-weight:600;font-size:.95rem;text-decoration:none;border-radius:10px;transition:background-color .2s}
        .primary{color:#fff;background:linear-gradient(100deg,#ffb347,#ff6a2b 45%,#ff3d7f)}.primary:hover{filter:brightness(1.08)}
        .ghost{color:#fbf7ff;border:1px solid rgba(255,255,255,.16)}.ghost:hover{background:rgba(255,255,255,.06)}
        a:focus-visible{outline:2px solid #ffb347;outline-offset:3px}
    </style>
</head>
<body>
    <main>
        <img src="{{ asset('images/brand/logo-tropical.png') }}" alt="{{ config('store.name', config('app.name')) }}" width="175" height="126">
        <p class="code" aria-hidden="true">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="primary">Voltar ao início</a>
            @hasSection('secondary')
                @yield('secondary')
            @endif
        </div>
    </main>
</body>
</html>
