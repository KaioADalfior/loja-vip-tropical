<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeçalhos de segurança para TODAS as páginas (loja e painel):
 * - Content-Security-Policy: só carrega scripts, estilos, fontes e imagens do próprio site;
 *   scripts inline só com "nonce" (gerado a cada requisição).
 * - impede que a loja seja embutida em outro site (clickjacking), "sniffing" de tipo e
 *   vazamento de URL completa para outros sites.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        if ($policy = $this->policy($nonce)) {
            $headers->set('Content-Security-Policy', $policy, false);
        }
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', $headers->get('X-Frame-Options', 'SAMEORIGIN'));
        $headers->set('Referrer-Policy', $headers->get('Referrer-Policy', 'strict-origin-when-cross-origin'));
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // HSTS só faz sentido (e só é aceito pelo navegador) em HTTPS.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /** null = sem CSP (apenas no desenvolvimento, quando o endereço do Vite não pode ser expresso na política). */
    private function policy(string $nonce): ?string
    {
        $script = ["'self'", "'nonce-{$nonce}'"];
        $style = ["'self'", "'unsafe-inline'"]; // atributos style="" (variáveis CSS de animação)
        $connect = ["'self'"];
        $font = ["'self'", 'data:'];
        $img = ["'self'", 'data:', 'blob:', 'https://cdn.discordapp.com']; // avatar do Discord na conta do jogador

        // Desenvolvimento (npm run dev): libera o servidor do Vite.
        if (Vite::isRunningHot()) {
            $hot = rtrim((string) file_get_contents(Vite::hotFile()));

            // Endereço IPv6 (ex.: http://[::1]:5173) não é aceito pela CSP: em desenvolvimento,
            // é melhor não enviar a política do que deixar a página sem estilo.
            if (str_contains($hot, '[')) {
                return null;
            }

            $ws = preg_replace('#^http#', 'ws', $hot);
            $script[] = $hot;
            $style[] = $hot;
            $font[] = $hot;
            $img[] = $hot;
            $connect = [...$connect, $hot, $ws];
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', $script),
            'style-src '.implode(' ', $style),
            'img-src '.implode(' ', $img),
            'font-src '.implode(' ', $font),
            'connect-src '.implode(' ', $connect),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
