<?php

namespace App\Services;

use App\Models\BreakGlassSession;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class BreakGlassService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Start a time-boxed, reasoned break-glass access session for a Platform Super Admin.
     */
    public function startSession(User $superAdmin, Organization $organization, string $reason, int $durationMinutes = 60): BreakGlassSession
    {
        if (! $superAdmin->is_super_admin) {
            throw ValidationException::withMessages([
                'auth' => ['Only Platform Super Administrators may initiate break-glass sessions.'],
            ]);
        }

        if (empty(trim($reason))) {
            throw ValidationException::withMessages([
                'reason' => ['A formal business justification reason is required for break-glass access.'],
            ]);
        }

        $durationMinutes = min(max($durationMinutes, 15), 120); // between 15 and 120 minutes

        // Terminate any existing active sessions for this super admin
        BreakGlassSession::where('super_admin_id', $superAdmin->id)
            ->where('status', 'active')
            ->update([
                'status' => 'terminated',
                'terminated_at' => now(),
            ]);

        $session = BreakGlassSession::create([
            'super_admin_id' => $superAdmin->id,
            'organization_id' => $organization->id,
            'reason' => $reason,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addMinutes($durationMinutes),
            'ip_address' => request()->ip(),
        ]);

        session([
            'break_glass_session_id' => $session->id,
            'break_glass_organization_id' => $organization->id,
            'break_glass_expires_at' => $session->expires_at->toIso8601String(),
        ]);

        $this->auditService->logBreakGlassEvent('break_glass.session_started', [
            'session_id' => $session->id,
            'super_admin_id' => $superAdmin->id,
            'super_admin_email' => $superAdmin->email,
            'organization_id' => $organization->id,
            'organization_name' => $organization->name,
            'reason' => $reason,
            'expires_at' => $session->expires_at->toIso8601String(),
        ]);

        return $session;
    }

    /**
     * Terminate an active break-glass session.
     */
    public function terminateSession(BreakGlassSession $session): void
    {
        $session->update([
            'status' => 'terminated',
            'terminated_at' => now(),
        ]);

        session()->forget([
            'break_glass_session_id',
            'break_glass_organization_id',
            'break_glass_expires_at',
        ]);

        $this->auditService->logBreakGlassEvent('break_glass.session_terminated', [
            'session_id' => $session->id,
            'organization_id' => $session->organization_id,
        ]);
    }

    /**
     * Get active break-glass session for the current super admin.
     */
    public function getActiveSession(?User $superAdmin = null): ?BreakGlassSession
    {
        $superAdmin = $superAdmin ?? auth()->user();

        if (! $superAdmin || ! $superAdmin->is_super_admin) {
            return null;
        }

        $sessionId = session('break_glass_session_id');

        if (! $sessionId) {
            return null;
        }

        $session = BreakGlassSession::find($sessionId);

        if (! $session || ! $session->isActive()) {
            session()->forget([
                'break_glass_session_id',
                'break_glass_organization_id',
                'break_glass_expires_at',
            ]);

            return null;
        }

        return $session;
    }
}
