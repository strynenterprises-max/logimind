<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds for the 19 standard roles.
     */
    public function run(): void
    {
        $allPermissions = Permission::all()->keyBy('slug');

        $roles = [
            // 1. Platform Super Administrator
            [
                'name' => 'Platform Super Administrator',
                'slug' => 'platform_super_admin',
                'description' => 'Operates the SaaS platform, provisions tenants, audited break-glass access',
                'is_system' => true,
                'is_sensitive' => true,
                'permissions' => $allPermissions->keys()->toArray(),
            ],
            // 2. Organization Owner
            [
                'name' => 'Organization Owner',
                'slug' => 'org_owner',
                'description' => 'Full administrative control over tenant organization',
                'is_system' => true,
                'is_sensitive' => true,
                'permissions' => $allPermissions->filter(fn ($p) => ! str_starts_with($p->slug, 'platform.'))->keys()->toArray(),
            ],
            // 3. Operations Director
            [
                'name' => 'Operations Director',
                'slug' => 'operations_director',
                'description' => 'Oversees fleet operations, loads, dispatch and safety',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'loads.load.create', 'loads.load.edit', 'loads.load.delete', 'loads.load.dispatch', 'loads.status.update',
                    'dispatch.board.view', 'dispatch.assignment.execute', 'dispatch.safety.override',
                    'tracking.location.view', 'tracking.location.update',
                    'fleet.truck.view', 'fleet.truck.create', 'fleet.truck.edit', 'fleet.maintenance.manage',
                    'safety.incident.view', 'safety.incident.create', 'safety.compliance.override',
                    'customers.customer.view', 'drivers.driver.view', 'drivers.compliance.view',
                    'documents.document.view', 'documents.document.upload', 'documents.pod.verify',
                    'ai.negotiator.execute', 'ai.copilot.query', 'ai.action.approve',
                ],
            ],
            // 4. Dispatch Supervisor
            [
                'name' => 'Dispatch Supervisor',
                'slug' => 'dispatch_supervisor',
                'description' => 'Supervises load planners and dispatchers',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'loads.load.create', 'loads.load.edit', 'loads.load.dispatch', 'loads.status.update',
                    'dispatch.board.view', 'dispatch.assignment.execute', 'dispatch.safety.override',
                    'tracking.location.view', 'tracking.location.update',
                    'fleet.truck.view', 'safety.incident.view', 'customers.customer.view', 'drivers.driver.view',
                    'documents.document.view', 'documents.document.upload', 'ai.copilot.query',
                ],
            ],
            // 5. Lead Dispatcher
            [
                'name' => 'Lead Dispatcher',
                'slug' => 'lead_dispatcher',
                'description' => 'Senior load planning, dispatch execution and routing',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'loads.load.create', 'loads.load.edit', 'loads.load.dispatch', 'loads.status.update',
                    'dispatch.board.view', 'dispatch.assignment.execute',
                    'tracking.location.view', 'tracking.location.update',
                    'fleet.truck.view', 'customers.customer.view', 'drivers.driver.view',
                    'documents.document.view', 'documents.document.upload',
                ],
            ],
            // 6. Dispatcher
            [
                'name' => 'Dispatcher',
                'slug' => 'dispatcher',
                'description' => 'Day-to-day load tracking, driver updates and dispatching',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'loads.load.create', 'loads.load.edit', 'loads.status.update',
                    'dispatch.board.view', 'dispatch.assignment.execute',
                    'tracking.location.view', 'tracking.location.update',
                    'drivers.driver.view', 'fleet.truck.view', 'documents.document.view',
                ],
            ],
            // 7. Driver / Owner-Operator
            [
                'name' => 'Driver',
                'slug' => 'driver',
                'description' => 'Mobile access for stop execution, GPS reporting, and POD upload',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'loads.status.update',
                    'tracking.location.update', 'documents.document.upload',
                ],
            ],
            // 8. Safety & Compliance Director
            [
                'name' => 'Safety & Compliance Director',
                'slug' => 'safety_director',
                'description' => 'Compliance enforcement, credential validation and safety overrides',
                'is_system' => true,
                'is_sensitive' => true,
                'permissions' => [
                    'safety.incident.view', 'safety.incident.create', 'safety.compliance.override',
                    'dispatch.safety.override', 'drivers.compliance.view', 'drivers.driver.edit',
                    'fleet.truck.view', 'fleet.maintenance.manage', 'documents.document.view',
                ],
            ],
            // 9. Safety Manager
            [
                'name' => 'Safety Manager',
                'slug' => 'safety_manager',
                'description' => 'DVIR defect tracking, driver qualification files and accidents',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'safety.incident.view', 'safety.incident.create', 'drivers.compliance.view',
                    'fleet.truck.view', 'documents.document.view',
                ],
            ],
            // 10. Fleet Maintenance Manager
            [
                'name' => 'Fleet Maintenance Manager',
                'slug' => 'maintenance_manager',
                'description' => 'Preventative maintenance, shop work orders, and fleet availability',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'fleet.truck.view', 'fleet.truck.create', 'fleet.truck.edit', 'fleet.maintenance.manage',
                    'safety.incident.view', 'documents.document.view', 'documents.document.upload',
                ],
            ],
            // 11. Shop Mechanic
            [
                'name' => 'Shop Mechanic',
                'slug' => 'shop_mechanic',
                'description' => 'Logs inspections and repairs against work orders',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'fleet.truck.view', 'fleet.maintenance.manage',
                ],
            ],
            // 12. Chief Financial Officer
            [
                'name' => 'Chief Financial Officer',
                'slug' => 'cfo',
                'description' => 'Executive financial oversight, approval authority, and audit review',
                'is_system' => true,
                'is_sensitive' => true,
                'permissions' => [
                    'invoices.invoice.view', 'invoices.invoice.create', 'invoices.invoice.approve', 'invoices.invoice.void', 'invoices.invoice.send',
                    'payments.payment.view', 'payments.payment.record', 'payments.allocation.execute',
                    'payroll.settlement.view', 'payroll.settlement.generate', 'payroll.settlement.approve',
                    'audit.log.view', 'settings.organization.view', 'ai.action.approve',
                ],
            ],
            // 13. Billing & Invoicing Specialist
            [
                'name' => 'Billing & Invoicing Specialist',
                'slug' => 'billing_specialist',
                'description' => 'Generates customer invoices, audits PODs, submits factoring schedules',
                'is_system' => true,
                'is_sensitive' => true,
                'permissions' => [
                    'invoices.invoice.view', 'invoices.invoice.create', 'invoices.invoice.send',
                    'documents.document.view', 'documents.pod.verify', 'loads.load.view',
                    'customers.customer.view',
                ],
            ],
            // 14. Accounts Receivable Specialist
            [
                'name' => 'Accounts Receivable Specialist',
                'slug' => 'ar_specialist',
                'description' => 'Records customer payments and executes invoice allocations',
                'is_system' => true,
                'is_sensitive' => true,
                'permissions' => [
                    'invoices.invoice.view', 'payments.payment.view', 'payments.payment.record',
                    'payments.allocation.execute', 'customers.customer.view',
                ],
            ],
            // 15. Payroll Specialist
            [
                'name' => 'Payroll Specialist',
                'slug' => 'payroll_specialist',
                'description' => 'Processes driver pay, mileage calculations, deductions and settlements',
                'is_system' => true,
                'is_sensitive' => true,
                'permissions' => [
                    'payroll.settlement.view', 'payroll.settlement.generate', 'payroll.settlement.approve',
                    'drivers.driver.view', 'loads.load.view',
                ],
            ],
            // 16. Account Manager (Sales)
            [
                'name' => 'Account Manager',
                'slug' => 'account_manager',
                'description' => 'Customer contracts, address book, lanes, and quote generation',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'customers.customer.view', 'customers.customer.create', 'customers.customer.edit',
                    'loads.load.view', 'loads.load.create', 'ai.copilot.query',
                ],
            ],
            // 17. Freight Broker / Agent
            [
                'name' => 'Freight Broker',
                'slug' => 'freight_broker',
                'description' => 'Load board negotiations, rate confirmations and broker interactions',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'loads.load.create', 'loads.load.edit',
                    'ai.negotiator.execute', 'ai.copilot.query', 'customers.customer.view',
                ],
            ],
            // 18. Customer / Shipper Representative
            [
                'name' => 'Customer Representative',
                'slug' => 'customer_rep',
                'description' => 'Portal access to view active loads and invoices for their customer account',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'tracking.location.view', 'invoices.invoice.view', 'documents.document.view',
                ],
            ],
            // 19. Read-Only Auditor
            [
                'name' => 'Read-Only Auditor',
                'slug' => 'read_only_auditor',
                'description' => 'Read-only compliance and accounting verification',
                'is_system' => true,
                'is_sensitive' => false,
                'permissions' => [
                    'loads.load.view', 'dispatch.board.view', 'tracking.location.view',
                    'invoices.invoice.view', 'payments.payment.view', 'payroll.settlement.view',
                    'fleet.truck.view', 'safety.incident.view', 'customers.customer.view',
                    'drivers.driver.view', 'documents.document.view', 'audit.log.view',
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            $permissionSlugs = $roleData['permissions'];
            unset($roleData['permissions']);

            $role = Role::firstOrCreate(
                [
                    'organization_id' => null,
                    'slug' => $roleData['slug'],
                ],
                $roleData
            );

            // Sync permissions
            $permissionIds = Permission::whereIn('slug', $permissionSlugs)->pluck('id')->toArray();
            $role->permissions()->sync($permissionIds);
        }
    }
}
