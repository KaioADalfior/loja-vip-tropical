<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Tentativas permitidas por e-mail + IP antes do bloqueio temporário. */
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 300; // 5 minutos

    /** Limite por IP, somando todos os e-mails (evita testar uma senha em vários e-mails). */
    public const MAX_ATTEMPTS_PER_IP = 20;

    public function showLogin(): View
    {
        return view('admin.auth.login');
    }

    public function login(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:160'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $throttleKey = 'admin-login:'.Str::lower($credentials['email']).'|'.$request->ip();
        $ipKey = 'admin-login-ip:'.$request->ip();

        foreach ([[$throttleKey, self::MAX_ATTEMPTS], [$ipKey, self::MAX_ATTEMPTS_PER_IP]] as [$key, $max]) {
            if (! RateLimiter::tooManyAttempts($key, $max)) {
                continue;
            }

            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                'email' => "Muitas tentativas. Tente novamente em {$minutes} minuto(s).",
            ]);
        }

        $ok = Auth::guard('admin')->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ]);

        if (! $ok) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);

            $audit->record('admin.login_failed', 'Tentativa de login sem sucesso no painel', properties: [
                'e-mail informado' => Str::limit($credentials['email'], 160),
            ]);

            // Mensagem genérica: não revela se o e-mail existe.
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $admin->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        \App\Http\Middleware\EnsureAdminIsActive::rememberPassword($request, $admin);

        $audit->record('admin.login', "{$admin->name} entrou no painel", $admin, admin: $admin);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        $audit->record('admin.logout', "{$admin->name} saiu do painel", $admin, admin: $admin);

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Você saiu do painel com segurança.');
    }
}
