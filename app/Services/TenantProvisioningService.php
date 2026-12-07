<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantProvisioningService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Provision a new organization with settings and an initial Owner user.
     *
     * @param array{
     *     name: string,
     *     slug?: string,
     *     dot_number?: string,
     *     mc_number?: string,
     *     email?: string,
     *     phone?: string,
     *     owner_first_name: string,
     *     owner_last_name: string,
     *     owner_email: string,
     *     owner_password?: string
     * } $data
     */
    public function provision(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $slug = $data['slug'] ?? Str::slug($data['name']);
            if (Organization::where('slug', $slug)->exists()) {
                $slug = $slug.'-'.Str::lower(Str::random(4));
            }

            $organization = Organization::create([
                'name' => $data['name'],
                'slug' => $slug,
                'dot_number' => $data['dot_number'] ?? null,
                'mc_number' => $data['mc_number'] ?? null,
                'email' => $data['email'] ?? $data['owner_email'],
                'phone' => $data['phone'] ?? null,
                'address_line1' => $data['address_line1'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'status' => 'active',
                'created_by' => auth()->id(),
            ]);

            // Default settings
            $settings = OrganizationSetting::create([
                'organization_id' => $organization->id,
                'cost_per_mile' => 2.10,
                'min_margin_percentage' => 15.00,
                'require_pod_for_invoice' => true,
                'auto_invoice_on_pod' => false,
                'default_payment_terms_days' => 30,
                'invoice_approval_threshold' => 5000.00,
                'timezone' => 'America/New_York',
                'currency' => 'USD',
            ]);

            // Owner User
            $owner = User::create([
                'organization_id' => $organization->id,
                'first_name' => $data['owner_first_name'],
                'last_name' => $data['owner_last_name'],
                'name' => $data['owner_first_name'].' '.$data['owner_last_name'],
                'email' => $data['owner_email'],
                'password' => $data['owner_password'] ?? Str::random(16),
                'status' => 'active',
                'is_super_admin' => false,
                'created_by' => auth()->id(),
            ]);

            // Attach Organization Owner role
            $ownerRole = Role::where('slug', 'org_owner')->first();
            if ($ownerRole) {
                $owner->roles()->attach($ownerRole->id, ['organization_id' => $organization->id]);
            }

            $this->auditService->log(
                action: 'organization.provisioned',
                entity: $organization,
                oldValues: null,
                newValues: [
                    'organization_id' => $organization->id,
                    'name' => $organization->name,
                    'owner_id' => $owner->id,
                    'owner_email' => $owner->email,
                ],
                flags: ['is_security_alert' => false]
            );

            return [
                'organization' => $organization,
                'settings' => $settings,
                'owner' => $owner,
            ];
        });
    }
}
