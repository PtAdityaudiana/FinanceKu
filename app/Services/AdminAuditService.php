<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AdminAuditService
{
    /**
     * Record an administrative action in the audit log.
     *
     * @param  array<string, mixed>|null  $details
     */
    public function record(
        User $admin,
        string $action,
        string $targetType,
        ?int $targetId,
        string $targetLabel,
        ?array $details = null,
        ?Request $request = null,
    ): AdminAuditLog {
        return AdminAuditLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_label' => mb_substr($targetLabel, 0, 150),
            'details' => $details,
            'ip_address' => $request?->ip(),
        ]);
    }
}
