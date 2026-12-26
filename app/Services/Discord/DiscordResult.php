<?php

namespace App\Services\Discord;

final readonly class DiscordResult
{
    private function __construct(
        public string $status, // sent | failed | skipped
        public ?string $reason = null,
    ) {}

    public static function sent(): self
    {
        return new self('sent');
    }

    public static function failed(string $reason): self
    {
        return new self('failed', mb_substr($reason, 0, 160));
    }

    public static function skipped(string $reason): self
    {
        return new self('skipped', mb_substr($reason, 0, 160));
    }

    public function ok(): bool
    {
        return $this->status === 'sent';
    }
}
