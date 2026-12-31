<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public static function record(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): void {
        try {
            $actorId = $userId ?? Auth::guard('sanctum')->id() ?? Auth::id();
            $req = request();

            AuditLog::create([
                'user_id' => $actorId,
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $req?->ip(),
                'user_agent' => $req?->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Không để lỗi audit log làm gián đoạn nghiệp vụ chính
        }
    }
}
