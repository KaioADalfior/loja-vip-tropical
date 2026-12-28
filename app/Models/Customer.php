<?php

namespace App\Models;

use App\Support\Cpf;
use App\Support\Mask;
use App\Support\Points;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Jogador da loja. Entra SOMENTE com o Discord (a loja não guarda senha).
 * CPF, e-mail e telefone ficam criptografados com a APP_KEY.
 */
class Customer extends Authenticatable
{
    protected $fillable = [
        'discord_id', 'discord_username', 'discord_name', 'discord_avatar',
        'name', 'cpf', 'cpf_last_digits', 'email', 'phone', 'character_id',
        'last_login_at', 'last_login_ip',
    ];

    // Saldo e bloqueio ficam fora do $fillable: só mudam pela carteira e pelo painel (forceFill).

    protected $hidden = ['cpf', 'email', 'phone', 'remember_token', 'last_login_ip'];

    protected function casts(): array
    {
        return [
            'cpf' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'balance_cents' => 'integer',
            'is_blocked' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function topups(): HasMany
    {
        return $this->hasMany(Topup::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function displayName(): string
    {
        return $this->discord_name ?: $this->discord_username;
    }

    public function firstName(): string
    {
        return explode(' ', trim((string) ($this->name ?: $this->displayName())))[0];
    }

    public function avatarUrl(): ?string
    {
        return $this->discord_avatar && preg_match('/^(a_)?[a-f0-9]{32}$/', $this->discord_avatar)
            ? "https://cdn.discordapp.com/avatars/{$this->discord_id}/{$this->discord_avatar}.png?size=64"
            : null;
    }

    public function formattedBalance(): string
    {
        return Points::format($this->balance_cents);
    }

    /** Dados obrigatórios da compra já preenchidos (nome, CPF e e-mail). */
    public function hasCompleteProfile(): bool
    {
        return filled($this->name) && Cpf::isValid((string) $this->cpf) && filled($this->email);
    }

    public function maskedCpf(): string
    {
        return $this->cpf ? Cpf::mask($this->cpf) : '—';
    }

    public function maskedEmail(): ?string
    {
        return $this->email ? Mask::email($this->email) : null;
    }

    public function maskedPhone(): ?string
    {
        return $this->phone ? Mask::phone($this->phone) : null;
    }
}
