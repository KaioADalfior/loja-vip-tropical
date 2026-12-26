<?php

namespace App\Services\Settings;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Ponto único de leitura das configurações públicas da loja.
 *
 * Valores editáveis vêm da tabela "settings" (Painel Admin), com config/store.php
 * como padrão. O resultado fica em cache e é limpo sempre que algo é salvo.
 * Somente dados PÚBLICOS passam por aqui: nunca webhooks ou credenciais.
 */
class StoreSettings
{
    /** Chaves que podem ser editadas pelo painel. */
    public const EDITABLE_KEYS = [
        'name',
        'short_description',
        'logo',
        'discord_url',
        'contact_email',
        'hero_tagline',
        'hero_subtitle',
        'instagram_url',
    ];


    private const CACHE_KEY = 'store.settings.v1';

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values ??= array_merge((array) config('store', []), $this->fromDatabase());
    }

    public function set(string $key, ?string $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        $this->flush();
    }

    public function flush(): void
    {
        $this->values = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // cache indisponível: segue sem cache
        }
    }

    /** @return array<string, string|null> */
    private function fromDatabase(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (QueryException) {
            // Banco ainda não migrado (ex.: primeira instalação): usa apenas config/store.php.
            return [];
        }
    }

    public function name(): string
    {
        return (string) $this->get('name', 'TROPICAL ROLEPLAY');
    }

    public function discordUrl(): ?string
    {
        $url = $this->get('discord_url');

        return is_string($url) && preg_match('#^https://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    public function instagramUrl(): ?string
    {
        $url = $this->get('instagram_url');

        return is_string($url) && preg_match('#^https://(www\.)?instagram\.com/#i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }


    public function contactEmail(): ?string
    {
        $email = $this->get('contact_email');

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public function logoUrl(): string
    {
        return self::assetUrl((string) $this->get('logo', config('store.logo')));
    }

    public function logoFallbackUrl(): string
    {
        // Logo enviada pelo painel não tem versão alternativa: usa a mesma.
        return $this->get('logo') !== config('store.logo')
            ? $this->logoUrl()
            : asset((string) config('store.logo_fallback'));
    }

    /**
     * Imagens padrão do banner (usadas também como arte ilustrativa dos produtos).
     *
     * @return array{large: string, small: string, fallback: string}
     */
    public function heroImages(): array
    {
        return [
            'large' => asset((string) config('store.hero_image')),
            'small' => asset((string) config('store.hero_image_small')),
            'fallback' => asset((string) config('store.hero_image_fallback')),
        ];
    }

    /** Modo demonstrativo = pagamento online desativado (sem credenciais do Mercado Pago). */
    public function isDemo(): bool
    {
        return ! app(\App\Contracts\Integrations\PaymentGateway::class)->isEnabled();
    }

    public function paymentsEnabled(): bool
    {
        return ! $this->isDemo();
    }

    /** Caminhos de upload ("storage/...") ou de public/ viram URLs absolutas. */
    public static function assetUrl(string $path): string
    {
        return preg_match('#^https?://#i', $path) ? $path : asset(ltrim($path, '/'));
    }
}
