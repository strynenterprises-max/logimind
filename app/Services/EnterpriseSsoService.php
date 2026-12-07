<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Role;
use App\Models\SsoProvider;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EnterpriseSsoService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Resolve active SSO provider by user email address domain.
     */
    public function resolveProviderByEmail(string $email): ?SsoProvider
    {
        $parts = explode('@', $email);
        $domain = strtolower(end($parts));

        return SsoProvider::where('email_domain', $domain)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Check if a user's domain enforces SSO.
     */
    public function isSsoEnforcedForEmail(string $email): bool
    {
        $provider = $this->resolveProviderByEmail($email);

        return $provider ? $provider->enforce_sso : false;
    }

    /**
     * Process SAML 2.0 Assertion Consumer Service (ACS) callback.
     * Authenticates or provisions user based on IdP assertion.
     *
     * @throws ValidationException
     */
    public function processSamlAcs(SsoProvider $provider, array $samlAttributes): User
    {
        $email = $samlAttributes['email'] ?? $samlAttributes['name_id'] ?? null;

        if (! $email) {
            throw ValidationException::withMessages([
                'sso' => ['SAML 2.0 assertion missing valid email NameID.'],
            ]);
        }

        $orgId = $provider->organization_id;

        // Find or provision user in organization
        $user = User::where('organization_id', $orgId)
            ->where('email', $email)
            ->first();

        if (! $user) {
            $firstName = $samlAttributes['first_name'] ?? 'SSO';
            $lastName = $samlAttributes['last_name'] ?? 'User';

            $user = User::create([
                'organization_id' => $orgId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'name' => "{$firstName} {$lastName}",
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'status' => 'active',
                'mfa_enabled' => false, // Delegated to enterprise IdP
            ]);

            // Assign standard default role
            $defaultRole = Role::where('slug', 'dispatcher')->first()
                ?? Role::where('slug', 'org_owner')->first();

            if ($defaultRole) {
                $user->roles()->attach($defaultRole->id);
            }

            $this->auditService->log(
                action: 'sso.user_provisioned',
                entity: $user,
                oldValues: null,
                newValues: ['email' => $user->email, 'provider' => $provider->provider_name],
                flags: ['sso_action' => true],
                organizationId: $orgId
            );
        }

        $user->update([
            'last_login_at' => now(),
            'failed_login_attempts' => 0,
        ]);

        $this->auditService->log(
            action: 'sso.login_success',
            entity: $user,
            oldValues: null,
            newValues: ['provider' => $provider->provider_name, 'protocol' => $provider->protocol],
            flags: ['sso_action' => true],
            organizationId: $orgId
        );

        return $user;
    }
}
