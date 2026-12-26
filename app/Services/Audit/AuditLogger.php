<?php

namespace App\Services\Audit;

use App\Events\AuditLogRecorded;
use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Registra ações administrativas no banco (fonte principal dos logs).
 * Nunca interrompe a ação do administrador: falhas são apenas anotadas no log do servidor.
 */
class AuditLogger
{
    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>  $properties  Dados extras. NUNCA incluir senhas ou URLs de webhook.
     */
    public function record(string $event, string $description, ?Model $subject = null, array $properties = [], ?Admin $admin = null): ?AuditLog
    {
        try {
            $admin ??= Auth::guard('admin')->user();

            $log = AuditLog::create([
                'admin_id' => $admin?->id,
                'event' => $event,
                'description' => Str::limit($description, 250),
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => $this->request->ip(),
                'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
            ]);

            AuditLogRecorded::dispatch($log);

            return $log;
        } catch (Throwable $e) {
            Log::warning('Falha ao registrar log de auditoria', ['event' => $event, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Alterações pendentes do model (CHAMAR ANTES DE save()):
     * ['campo' => ['de' => valor antigo, 'para' => valor novo]].
     *
     * @param  list<string>  $ignore
     */
    public static function diff(Model $model, array $ignore = ['updated_at', 'search_index']): array
    {
        $changes = [];

        foreach ($model->getDirty() as $field => $new) {
            if (in_array($field, $ignore, true)) {
                continue;
            }
            $changes[$field] = ['de' => $model->getOriginal($field), 'para' => $model->getAttribute($field)];
        }

        return $changes;
    }
}
