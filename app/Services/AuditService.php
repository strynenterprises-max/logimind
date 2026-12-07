<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    /**
     * Write an append-only audit log entry.
     */
    public function log(
        string $action,
        Model|string|null $entity = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        array $flags = []
    ): AuditLog {
        $actor = auth()->user();
        $actorId = $actor?->id;
        $orgId = $actor?->organization_id;

        // If actor is super admin operating in break-glass, record tenant context
        if ($actor?->is_super_admin && session()->has('break_glass_organization_id')) {
            $orgId = session('break_glass_organization_id');
            $flags['is_break_glass'] = true;
            $flags['break_glass_session_id'] = session('break_glass_session_id');
        } elseif (request()->header('X-Break-Glass-Session')) {
            $flags['is_break_glass'] = true;
            $flags['break_glass_session_id'] = request()->header('X-Break-Glass-Session');
            if (request()->header('X-Break-Glass-Tenant')) {
                $orgId = request()->header('X-Break-Glass-Tenant');
            }
        }

        $auditableType = null;
        $auditableId = null;

        if ($entity instanceof Model) {
            $auditableType = get_class($entity);
            $auditableId = (string) $entity->getKey();
            if (empty($orgId) && isset($entity->organization_id)) {
                $orgId = $entity->organization_id;
            }
        } elseif (is_string($entity)) {
            $auditableType = $entity;
        }

        return AuditLog::create([
            'organization_id' => $orgId,
            'actor_id' => $actorId,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'flags' => ! empty($flags) ? $flags : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Log a security incident or cross-tenant access violation.
     */
    public function logSecurityEvent(string $action, ?string $reason = null, array $details = []): AuditLog
    {
        return $this->log(
            action: $action,
            entity: 'SecurityIncident',
            oldValues: null,
            newValues: array_merge(['reason' => $reason], $details),
            flags: ['is_security_alert' => true]
        );
    }

    /**
     * Log a permission change.
     */
    public function logPermissionChange(Model $target, array $oldRolesOrPerms, array $newRolesOrPerms): AuditLog
    {
        return $this->log(
            action: 'permission.modified',
            entity: $target,
            oldValues: $oldRolesOrPerms,
            newValues: $newRolesOrPerms,
            flags: ['is_permission_change' => true]
        );
    }

    /**
     * Log a break glass impersonation action.
     */
    public function logBreakGlassEvent(string $action, array $details = []): AuditLog
    {
        return $this->log(
            action: $action,
            entity: 'BreakGlassSession',
            oldValues: null,
            newValues: $details,
            flags: ['is_break_glass' => true, 'is_security_alert' => true]
        );
    }
}
