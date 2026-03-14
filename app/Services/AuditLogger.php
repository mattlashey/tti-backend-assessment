<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuditLogger
{
    public function logModelEvent(
        string $action,
        Model $model,
        ?array $oldValues = null,
        ?array $newValues = null,
        array $metadata = []
    ): void {
        if (! $this->canWriteAuditLogs()) {
            return;
        }

        $request = app()->bound('request') ? request() : null;
        $user = $request?->user();

        AuditLog::create([
            'action' => $action,
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'actor_type' => $user ? $user::class : null,
            'actor_id' => $user?->getKey(),
            'route' => $request?->path(),
            'method' => $request?->method(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata,
        ]);
    }

    public function logApiRequest(Request $request, SymfonyResponse|Response $response, float $durationMs): void
    {
        if (! $this->canWriteAuditLogs()) {
            return;
        }

        $user = $request->user();

        AuditLog::create([
            'action' => 'api.request',
            'actor_type' => $user ? $user::class : null,
            'actor_id' => $user?->getKey(),
            'route' => $request->path(),
            'method' => $request->method(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status_code' => $response->getStatusCode(),
            'metadata' => [
                'duration_ms' => round($durationMs, 2),
            ],
        ]);
    }

    private function canWriteAuditLogs(): bool
    {
        return Schema::hasTable('audit_logs');
    }
}
