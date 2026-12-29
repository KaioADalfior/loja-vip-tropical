<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Só o servidor FiveM entra na API de entregas: token Bearer (FIVEM_DELIVERY_TOKEN) e,
 * se configurado, IP na lista FIVEM_ALLOWED_IPS. Sem token configurado, a API fica desligada.
 */
class AuthenticateFivemServer
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('store.fivem.token', '');

        if (strlen($token) < 32) {
            return response()->json(['error' => 'Entrega automática desligada na loja.'], 503);
        }

        $allowed = (array) config('store.fivem.allowed_ips', []);
        if ($allowed !== [] && ! in_array($request->ip(), $allowed, true)) {
            return response()->json(['error' => 'IP não autorizado.'], 403);
        }

        $sent = (string) $request->bearerToken();
        if ($sent === '' || ! hash_equals($token, $sent)) {
            return response()->json(['error' => 'Token inválido.'], 401);
        }

        return $next($request);
    }
}
