<?php

namespace App\Services;

use App\Models\PortalActivityLog;
use App\Models\PortalUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PortalAuthService
{
    /**
     * Authenticate portal user with email and password within the organization scope.
     *
     * @throws ValidationException
     */
    public function authenticate(string $email, string $password, ?string $organizationSlug = null): PortalUser
    {
        $query = PortalUser::where('email', $email)->where('status', PortalUser::STATUS_ACTIVE);

        if ($organizationSlug) {
            $query->whereHas('organization', fn ($q) => $q->where('slug', $organizationSlug));
        }

        $portalUser = $query->first();

        if (! $portalUser || ! Hash::check($password, $portalUser->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid portal credentials or inactive portal account.'],
            ]);
        }

        $portalUser->update(['last_login_at' => now()]);

        session([
            'portal_user_id' => $portalUser->id,
            'portal_type' => $portalUser->portal_type,
            'portal_customer_id' => $portalUser->customer_id,
            'portal_organization_id' => $portalUser->organization_id,
        ]);

        return $portalUser;
    }

    /**
     * Log portal activity.
     */
    public function logActivity(
        PortalUser $user,
        string $action,
        ?string $resourceType = null,
        ?string $resourceId = null
    ): PortalActivityLog {
        return PortalActivityLog::create([
            'organization_id' => $user->organization_id,
            'portal_user_id' => $user->id,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Get currently authenticated portal user from session.
     */
    public function getCurrentPortalUser(): ?PortalUser
    {
        $portalUserId = session('portal_user_id');

        return $portalUserId ? PortalUser::find($portalUserId) : null;
    }

    /**
     * Logout portal user and clear session.
     */
    public function logout(): void
    {
        session()->forget([
            'portal_user_id',
            'portal_type',
            'portal_customer_id',
            'portal_organization_id',
        ]);
    }
}
