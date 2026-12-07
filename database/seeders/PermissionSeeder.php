<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $catalog = [
            // Loads
            ['module' => 'loads', 'resource' => 'load', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'loads', 'resource' => 'load', 'action' => 'create', 'is_sensitive' => false],
            ['module' => 'loads', 'resource' => 'load', 'action' => 'edit', 'is_sensitive' => false],
            ['module' => 'loads', 'resource' => 'load', 'action' => 'delete', 'is_sensitive' => false],
            ['module' => 'loads', 'resource' => 'load', 'action' => 'dispatch', 'is_sensitive' => false],
            ['module' => 'loads', 'resource' => 'status', 'action' => 'update', 'is_sensitive' => false],

            // Dispatch & Tracking
            ['module' => 'dispatch', 'resource' => 'board', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'dispatch', 'resource' => 'assignment', 'action' => 'execute', 'is_sensitive' => false],
            ['module' => 'dispatch', 'resource' => 'safety', 'action' => 'override', 'is_sensitive' => true],
            ['module' => 'tracking', 'resource' => 'location', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'tracking', 'resource' => 'location', 'action' => 'update', 'is_sensitive' => false],

            // Accounting & Invoicing
            ['module' => 'invoices', 'resource' => 'invoice', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'invoices', 'resource' => 'invoice', 'action' => 'create', 'is_sensitive' => false],
            ['module' => 'invoices', 'resource' => 'invoice', 'action' => 'approve', 'is_sensitive' => true],
            ['module' => 'invoices', 'resource' => 'invoice', 'action' => 'void', 'is_sensitive' => true],
            ['module' => 'invoices', 'resource' => 'invoice', 'action' => 'send', 'is_sensitive' => false],
            ['module' => 'payments', 'resource' => 'payment', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'payments', 'resource' => 'payment', 'action' => 'record', 'is_sensitive' => true],
            ['module' => 'payments', 'resource' => 'allocation', 'action' => 'execute', 'is_sensitive' => true],
            ['module' => 'payroll', 'resource' => 'settlement', 'action' => 'view', 'is_sensitive' => true],
            ['module' => 'payroll', 'resource' => 'settlement', 'action' => 'generate', 'is_sensitive' => true],
            ['module' => 'payroll', 'resource' => 'settlement', 'action' => 'approve', 'is_sensitive' => true],

            // Fleet, Safety & Maintenance
            ['module' => 'fleet', 'resource' => 'truck', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'truck', 'action' => 'create', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'truck', 'action' => 'edit', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'truck', 'action' => 'delete', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'trailer', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'trailer', 'action' => 'create', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'trailer', 'action' => 'edit', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'trailer', 'action' => 'delete', 'is_sensitive' => false],
            ['module' => 'fleet', 'resource' => 'maintenance', 'action' => 'manage', 'is_sensitive' => false],
            ['module' => 'safety', 'resource' => 'incident', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'safety', 'resource' => 'incident', 'action' => 'create', 'is_sensitive' => false],
            ['module' => 'safety', 'resource' => 'compliance', 'action' => 'override', 'is_sensitive' => true],

            // Customers & Drivers
            ['module' => 'customers', 'resource' => 'customer', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'customers', 'resource' => 'customer', 'action' => 'create', 'is_sensitive' => false],
            ['module' => 'customers', 'resource' => 'customer', 'action' => 'edit', 'is_sensitive' => false],
            ['module' => 'customers', 'resource' => 'customer', 'action' => 'delete', 'is_sensitive' => false],
            ['module' => 'drivers', 'resource' => 'driver', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'drivers', 'resource' => 'driver', 'action' => 'create', 'is_sensitive' => false],
            ['module' => 'drivers', 'resource' => 'driver', 'action' => 'edit', 'is_sensitive' => false],
            ['module' => 'drivers', 'resource' => 'driver', 'action' => 'delete', 'is_sensitive' => false],
            ['module' => 'drivers', 'resource' => 'compliance', 'action' => 'view', 'is_sensitive' => false],

            // Documents
            ['module' => 'documents', 'resource' => 'document', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'documents', 'resource' => 'document', 'action' => 'upload', 'is_sensitive' => false],
            ['module' => 'documents', 'resource' => 'pod', 'action' => 'verify', 'is_sensitive' => false],

            // Administration & Settings
            ['module' => 'users', 'resource' => 'user', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'users', 'resource' => 'user', 'action' => 'create', 'is_sensitive' => true],
            ['module' => 'users', 'resource' => 'user', 'action' => 'edit', 'is_sensitive' => true],
            ['module' => 'users', 'resource' => 'role', 'action' => 'assign', 'is_sensitive' => true],
            ['module' => 'roles', 'resource' => 'role', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'roles', 'resource' => 'role', 'action' => 'create', 'is_sensitive' => true],
            ['module' => 'roles', 'resource' => 'role', 'action' => 'edit', 'is_sensitive' => true],
            ['module' => 'settings', 'resource' => 'organization', 'action' => 'view', 'is_sensitive' => false],
            ['module' => 'settings', 'resource' => 'organization', 'action' => 'edit', 'is_sensitive' => true],
            ['module' => 'audit', 'resource' => 'log', 'action' => 'view', 'is_sensitive' => true],

            // AI & Platform
            ['module' => 'ai', 'resource' => 'negotiator', 'action' => 'execute', 'is_sensitive' => false],
            ['module' => 'ai', 'resource' => 'copilot', 'action' => 'query', 'is_sensitive' => false],
            ['module' => 'ai', 'resource' => 'action', 'action' => 'approve', 'is_sensitive' => true],
            ['module' => 'platform', 'resource' => 'organization', 'action' => 'provision', 'is_sensitive' => true],
            ['module' => 'platform', 'resource' => 'break_glass', 'action' => 'execute', 'is_sensitive' => true],
        ];

        foreach ($catalog as $item) {
            $slug = "{$item['module']}.{$item['resource']}.{$item['action']}";
            Permission::firstOrCreate(
                ['slug' => $slug],
                [
                    'module' => $item['module'],
                    'resource' => $item['resource'],
                    'action' => $item['action'],
                    'name' => ucwords("{$item['action']} {$item['resource']} ({$item['module']})"),
                    'description' => "Allows actor to {$item['action']} {$item['resource']}",
                    'is_sensitive' => $item['is_sensitive'],
                ]
            );
        }
    }
}
