<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Auth\DiscordOAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;

/** Entrar e sair da loja com a conta do Discord. */
class DiscordLoginController extends Controller
{
    /** Para onde voltar depois do login (página que pediu login). */
    public const INTENDED = 'customer.intended';

    private const STATE = 'customer.oauth_state';

    public function redirect(Request $request, DiscordOAuth $discord): RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('account.show');
        }

        if (! $discord->isConfigured()) {
            return redirect()->route('home')->with('cart_error', 'O login com Discord ainda não está disponível nesta loja.');
        }

        // Volta para a página de origem, se for desta loja.
        $back = (string) $request->query('voltar', '');
        if ($back !== '' && str_starts_with($back, '/') && ! str_starts_with($back, '//')) {
            $request->session()->put(self::INTENDED, $back);
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE, $state);

        return redirect()->away($discord->authorizeUrl($state));
    }

    public function callback(Request $request, DiscordOAuth $discord): RedirectResponse
    {
        $expected = (string) $request->session()->pull(self::STATE, '');
        $state = (string) $request->query('state', '');
        $code = $request->query('code');

        // Sem "state" igual ao da sessão: o pedido de login não saiu desta loja (proteção contra CSRF).
        if ($expected === '' || ! hash_equals($expected, $state) || ! is_string($code) || $code === '') {
            return redirect()->route('home')->with('cart_error', $request->query('error') === 'access_denied'
                ? 'Login cancelado no Discord.'
                : 'Não foi possível concluir o login. Tente entrar de novo.');
        }

        try {
            $profile = $discord->user($code);
        } catch (RuntimeException $e) {
            return redirect()->route('home')->with('cart_error', $e->getMessage());
        }

        $customer = Customer::firstOrNew(['discord_id' => $profile['id']]);

        if ($customer->exists && $customer->is_blocked) {
            return redirect()->route('home')->with('cart_error', 'Sua conta está bloqueada nesta loja. Fale com a equipe no Discord.');
        }

        $customer->fill([
            'discord_username' => $profile['username'],
            'discord_name' => $profile['global_name'],
            'discord_avatar' => $profile['avatar'],
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // O e-mail do Discord só preenche o cadastro se ainda estiver vazio.
        if (! filled($customer->email) && $profile['email']) {
            $customer->email = $profile['email'];
        }

        $customer->save();

        Auth::guard('customer')->login($customer, remember: true);
        $request->session()->regenerate();

        $target = (string) $request->session()->pull(self::INTENDED, '');

        return redirect($target !== '' ? $target : route('account.show'))
            ->with('notice', 'Olá, '.$customer->displayName().'! Você entrou com o Discord.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('notice', 'Você saiu da sua conta.');
    }
}
