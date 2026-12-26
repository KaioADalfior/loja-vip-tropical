<?php

namespace App\Services\Auth;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Login com o Discord (OAuth2, escopos "identify" e "email").
 * O Client Secret fica só no servidor; o navegador recebe apenas o código de uso único.
 */
class DiscordOAuth
{
    public function isConfigured(): bool
    {
        return filled(config('services.discord_oauth.client_id')) && filled(config('services.discord_oauth.client_secret'));
    }

    public function redirectUri(): string
    {
        return route('auth.discord.callback');
    }

    public function authorizeUrl(string $state): string
    {
        return config('services.discord_oauth.authorize_url').'?'.http_build_query([
            'client_id' => config('services.discord_oauth.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'identify email',
            'state' => $state,
            'prompt' => 'none',
        ]);
    }

    /**
     * Troca o código pelo perfil do jogador.
     *
     * @return array{id: string, username: string, global_name: ?string, avatar: ?string, email: ?string}
     *
     * @throws RuntimeException quando o Discord recusa ou não responde
     */
    public function user(string $code): array
    {
        $api = rtrim((string) config('services.discord_oauth.api_url'), '/');

        try {
            $token = Http::asForm()->acceptJson()->timeout(10)->post($api.'/oauth2/token', [
                'client_id' => config('services.discord_oauth.client_id'),
                'client_secret' => config('services.discord_oauth.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $this->redirectUri(),
            ]);

            if (! $token->successful() || ! is_string($token->json('access_token'))) {
                Log::warning('Discord: falha ao trocar o código de login.', ['http' => $token->status(), 'erro' => $token->json('error')]);

                throw new RuntimeException('O Discord não confirmou o login. Tente entrar de novo.');
            }

            $me = Http::withToken($token->json('access_token'))->acceptJson()->timeout(10)->get($api.'/users/@me');
        } catch (ConnectionException) {
            throw new RuntimeException('O Discord não respondeu. Tente entrar de novo em instantes.');
        }

        $id = (string) $me->json('id');

        if (! $me->successful() || ! preg_match('/^\d{17,20}$/', $id)) {
            throw new RuntimeException('Não foi possível ler sua conta do Discord. Tente entrar de novo.');
        }

        $email = $me->json('verified') === true ? $me->json('email') : null;

        return [
            'id' => $id,
            'username' => mb_substr((string) $me->json('username'), 0, 64),
            'global_name' => is_string($me->json('global_name')) ? mb_substr($me->json('global_name'), 0, 100) : null,
            'avatar' => is_string($me->json('avatar')) ? $me->json('avatar') : null,
            'email' => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_strtolower($email) : null,
        ];
    }
}
