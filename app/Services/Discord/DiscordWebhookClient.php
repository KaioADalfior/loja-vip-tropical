<?php

namespace App\Services\Discord;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envia mensagens para webhooks do Discord.
 *
 * Garantias:
 * - nunca lança exceção (uma falha no Discord não pode afetar a loja/painel);
 * - só envia para URLs oficiais de webhook do Discord (evita uso indevido do servidor);
 * - a URL completa nunca é escrita nos logs do servidor;
 * - respeita o limite de requisições do Discord (HTTP 429) com uma nova tentativa curta.
 */
class DiscordWebhookClient
{
    /** URLs aceitas: apenas webhooks oficiais do Discord. */
    public const URL_PATTERN = '#^https://(?:(?:ptb|canary)\.)?discord(?:app)?\.com/api/webhooks/\d{5,30}/[A-Za-z0-9_\-]{20,200}$#';

    /** Maior espera aceitável (segundos) quando o Discord pede para aguardar. */
    private const MAX_RETRY_WAIT = 3.0;

    public static function isValidUrl(?string $url): bool
    {
        return is_string($url) && preg_match(self::URL_PATTERN, $url) === 1;
    }

    /** "https://discord.com/api/webhooks/1234…(oculto)" — seguro para logs. */
    public static function mask(?string $url): string
    {
        if (! is_string($url) || $url === '') {
            return '(vazio)';
        }

        return preg_replace('#(/webhooks/\d{4})\d*/.+$#', '$1…/(oculto)', $url) ?? '(oculto)';
    }

    public function send(string $url, array $payload): DiscordResult
    {
        if (! self::isValidUrl($url)) {
            Log::warning('Discord: URL de webhook inválida, envio ignorado.', ['webhook' => self::mask($url)]);

            return DiscordResult::failed('URL de webhook inválida');
        }

        try {
            $response = $this->post($url, $payload);

            if ($response->status() === 429) {
                $wait = (float) ($response->json('retry_after') ?? 1);

                if ($wait <= self::MAX_RETRY_WAIT) {
                    usleep((int) ($wait * 1_000_000));
                    $response = $this->post($url, $payload);
                }
            }

            if ($response->successful()) {
                return DiscordResult::sent();
            }

            $reason = match (true) {
                $response->status() === 404 => 'Webhook não encontrado (foi excluído no Discord?)',
                $response->status() === 401, $response->status() === 403 => 'Webhook sem permissão',
                $response->status() === 429 => 'Limite de mensagens do Discord atingido',
                $response->status() === 400 => 'Mensagem recusada pelo Discord',
                default => 'Discord respondeu HTTP '.$response->status(),
            };

            Log::warning('Discord: falha ao enviar log.', ['webhook' => self::mask($url), 'status' => $response->status()]);

            return DiscordResult::failed($reason);
        } catch (ConnectionException) {
            Log::warning('Discord: sem conexão ou tempo esgotado.', ['webhook' => self::mask($url)]);

            return DiscordResult::failed('Sem conexão com o Discord (tempo esgotado)');
        } catch (Throwable $e) {
            Log::warning('Discord: erro inesperado ao enviar log.', ['webhook' => self::mask($url), 'error' => class_basename($e)]);

            return DiscordResult::failed('Erro inesperado ao enviar');
        }
    }

    private function post(string $url, array $payload)
    {
        return Http::timeout(config('services.discord.timeout', 5))
            ->connectTimeout(3)
            ->acceptJson()
            ->asJson()
            ->post($url, $payload);
    }
}
