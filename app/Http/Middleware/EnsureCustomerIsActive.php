<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Encerra a sessão de um jogador bloqueado pela equipe enquanto estava logado. */
class EnsureCustomerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = Auth::guard('customer')->user();

        if ($customer && $customer->is_blocked) {
            Auth::guard('customer')->logout();
            $request->session()->regenerate();

            return redirect()->route('home')->with('cart_error', 'Sua conta está bloqueada nesta loja. Fale com a equipe no Discord.');
        }

        return $next($request);
    }
}
