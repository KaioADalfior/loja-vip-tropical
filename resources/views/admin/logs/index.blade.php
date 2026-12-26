@php use App\Support\AuditEvents; @endphp
<x-layouts.admin title="Logs">
    <x-admin.page-header title="Logs de atividade" subtitle="Registro de todas as ações realizadas no painel." />

    <form method="GET" class="admin-filters" role="search">
        <div class="field field--search">
            <x-icon name="search" class="field__icon" />
            <label for="busca" class="visually-hidden">Buscar</label>
            <input type="search" id="busca" name="busca" value="{{ $filters['search'] }}" placeholder="Buscar na descrição" maxlength="60">
        </div>
        <div class="field field--select">
            <x-icon name="list-filter" class="field__icon" />
            <label for="evento" class="visually-hidden">Evento</label>
            <select id="evento" name="evento" data-autosubmit>
                <option value="">Todos os eventos</option>
                @foreach (AuditEvents::LABELS as $value => $label)
                    <option value="{{ $value }}" @selected($filters['event'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field field--select">
            <x-icon name="user" class="field__icon" />
            <label for="admin" class="visually-hidden">Administrador</label>
            <select id="admin" name="admin" data-autosubmit>
                <option value="">Todos os administradores</option>
                @foreach ($admins as $a)
                    <option value="{{ $a->id }}" @selected($filters['adminId'] === $a->id)>{{ $a->name }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.button type="submit" variant="ghost" size="sm" icon="search">Filtrar</x-ui.button>
    </form>

    <div class="admin-table-wrap">
        <table class="admin-table admin-table--logs">
            <thead>
                <tr>
                    <th scope="col">Data e hora</th>
                    <th scope="col">Evento</th>
                    <th scope="col">Descrição</th>
                    <th scope="col">Administrador</th>
                    <th scope="col">IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="nowrap"><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('d/m/Y H:i:s') }}</time></td>
                        <td><span class="admin-badge tone-{{ AuditEvents::tone($log->event) }}">{{ AuditEvents::label($log->event) }}</span></td>
                        <td>
                            {{ $log->description }}
                            @if ($log->publicProperties())
                                <details class="admin-log-props">
                                    <summary>Detalhes</summary>
                                    <dl>
                                        @foreach ($log->publicProperties() as $key => $value)
                                            <div><dt>{{ $key }}</dt><dd>{{ is_array($value) ? implode(', ', array_map(fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v, $value)) : $value }}</dd></div>
                                        @endforeach
                                    </dl>
                                </details>
                            @endif
                        </td>
                        <td>{{ $log->admin?->name ?? '—' }}</td>
                        <td class="nowrap admin-muted">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="admin-empty">Nenhum log encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->onEachSide(1)->links('components.ui.pagination') }}
</x-layouts.admin>
