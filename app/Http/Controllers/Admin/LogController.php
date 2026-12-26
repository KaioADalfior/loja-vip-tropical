<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Support\AuditEvents;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $event = array_key_exists((string) $request->query('evento'), AuditEvents::LABELS) ? $request->query('evento') : null;
        $adminId = $request->integer('admin') ?: null;
        $search = trim((string) $request->query('busca', ''));

        $logs = AuditLog::with('admin')
            ->when($event, fn ($q) => $q->where('event', $event))
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->when($search !== '', fn ($q) => $q->where('description', 'like', '%'.str_replace(['%', '_'], '', $search).'%'))
            ->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.logs.index', [
            'logs' => $logs,
            'admins' => Admin::orderBy('name')->get(['id', 'name']),
            'filters' => compact('event', 'adminId', 'search'),
        ]);
    }
}
