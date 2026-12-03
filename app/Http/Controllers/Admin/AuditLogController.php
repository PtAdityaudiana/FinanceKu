<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display paginated administrative activity audit logs.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'target_type' => ['nullable', 'in:all,category,user,profile'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $filters = [
            'target_type' => $validated['target_type'] ?? 'all',
            'search' => trim((string) ($validated['search'] ?? '')),
        ];

        $logs = AdminAuditLog::query()
            ->with('admin:id,name,email')
            ->when(
                in_array($filters['target_type'], ['category', 'user', 'profile'], true),
                fn ($q) => $q->where('target_type', $filters['target_type']),
            )
            ->when(
                $filters['search'] !== '',
                fn ($q) => $q->where(function ($subQuery) use ($filters): void {
                    $subQuery->where('target_label', 'like', '%'.$filters['search'].'%')
                        ->orWhere('action', 'like', '%'.$filters['search'].'%');
                }),
            )
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
        ]);
    }
}
