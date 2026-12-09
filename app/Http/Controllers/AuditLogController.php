<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $event = (string) $request->query('event', '');
        $module = (string) $request->query('module', '');
        $userId = (string) $request->query('user_id', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');

        $logs = AuditLog::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('user_name', 'like', "%{$search}%")
                        ->orWhere('auditable_label', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($event !== '' && array_key_exists($event, AuditLog::EVENTS), fn ($query) => $query->where('event', $event))
            ->when($module !== '' && array_key_exists($module, AuditLog::AUDITABLE_MODELS), fn ($query) => $query->where('auditable_type', $module))
            ->when($userId !== '' && ctype_digit($userId), fn ($query) => $query->where('user_id', (int) $userId))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'filters' => compact('search', 'event', 'module', 'userId', 'dateFrom', 'dateTo'),
        ]);
    }

    public function show(AuditLog $auditLog): View
    {
        $auditLog->load('user');

        return view('audit-logs.show', [
            'log' => $auditLog,
        ]);
    }
}
