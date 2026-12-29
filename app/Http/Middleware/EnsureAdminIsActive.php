<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Encerra a sessão de um usuário do painel que foi desativado, ou cuja senha foi trocada
 * (pelo Dono, na Equipe, ou pelo terminal) depois que ele entrou.
 */
class EnsureAdminIsActive
{
    private const SESSION_KEY = 'admin_password_check';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();

        if ($admin && ! $admin->is_active) {
            return $this->logout($request, 'Sua conta foi desativada.');
        }

        if ($admin) {
            $stored = $request->session()->get(self::SESSION_KEY);

            if (! is_array($stored) || ($stored['id'] ?? null) !== $admin->getKey()) {
                // Sessão aberta antes desta verificação: passa a acompanhar a partir de agora.
                self::rememberPassword($request, $admin);
            } elseif (! hash_equals((string) ($stored['hash'] ?? ''), self::fingerprint($admin))) {
                return $this->logout($request, 'Sua senha foi alterada. Entre novamente.');
            }
        }

        return $next($request);
    }

    /** Guarda na sessão uma marca da senha atual (no login e quando o próprio usuário troca a senha). */
    public static function rememberPassword(Request $request, Admin $admin): void
    {
        $request->session()->put(self::SESSION_KEY, ['id' => $admin->getKey(), 'hash' => self::fingerprint($admin)]);
    }

    /** Marca da senha (HMAC do hash): não guarda a senha nem o hash na sessão. */
    private static function fingerprint(Admin $admin): string
    {
        return hash_hmac('sha256', (string) $admin->getAuthPassword(), (string) config('app.key'));
    }

    private function logout(Request $request, string $message): Response
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->withErrors(['email' => $message]);
    }
}
