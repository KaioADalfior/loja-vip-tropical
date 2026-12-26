<?php

namespace App\Events;

use App\Models\AuditLog;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Disparado após cada registro de auditoria.
 * Ponto de extensão: nenhum listener por padrão (as ações do painel não vão ao Discord).
 */
class AuditLogRecorded
{
    use Dispatchable;

    public function __construct(public AuditLog $log) {}
}
