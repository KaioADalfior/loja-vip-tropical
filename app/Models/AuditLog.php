<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de auditoria das ações do painel (Painel → Logs). Não é enviado ao Discord.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'admin_id', 'event', 'description', 'subject_type', 'subject_id', 'properties', 'ip_address', 'user_agent',
    ];

    /** Propriedades visíveis (as que começam com "_" são internas). */
    public function publicProperties(): array
    {
        return array_filter((array) $this->properties, fn ($key) => ! str_starts_with((string) $key, '_'), ARRAY_FILTER_USE_KEY);
    }

    protected function casts(): array
    {
        return ['properties' => 'array', 'created_at' => 'datetime'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
