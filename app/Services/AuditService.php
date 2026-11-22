<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class AuditService
{
    /**
     * @param  array<string, string|null>  $filters
     */
    public function listing(array $filters, int $page = 1): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('user:id,name,role')
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['user_id'] ?? null, fn ($query, string $userId) => $query->where('user_id', (int) $userId))
            ->when($filters['start'] ?? null, fn ($query, string $start) => $query
                ->where('created_at', '>=', $start.' 00:00:00'))
            ->when($filters['end'] ?? null, fn ($query, string $end) => $query
                ->where('created_at', '<=', $end.' 23:59:59'))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'page', $page)
            ->withQueryString();
    }

    public function log(
        string $action,
        ?User $user = null,
        ?string $entityType = null,
        ?int $entityId = null,
        array $meta = [],
        ?string $ip = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'meta' => $meta === [] ? null : $meta,
            'ip' => $ip,
        ]);
    }
}
