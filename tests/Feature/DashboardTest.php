<?php

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\LoadStop;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\TransitException;
use App\Models\Truck;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Northline Carriers',
        'slug' => 'northline-carriers',
        'status' => 'active',
        'dot_number' => '334455',
        'mc_number' => 'MC-7788',
    ]);
    OrganizationSetting::create(['organization_id' => $this->org->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->operator = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Elena',
        'last_name' => 'Ops',
        'name' => 'Elena Ops',
        'email' => 'elena@northline.test',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->operator->roles()->attach($ownerRole->id);

    $this->withSession(['mfa_verified' => true]);
});

test('unauthenticated visitors are redirected from the dashboard to login', function () {
    auth()->logout();

    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('operations dashboard renders greeting, live freight and attention metrics', function () {
    $customer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Harbor Retail Group',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 75000,
    ]);

    $driver = Driver::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Miles',
        'last_name' => 'Hart',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.62,
        'cdl_number' => 'CDL-MH-01',
        'cdl_expiration_date' => now()->addYear(),
        'medical_card_expiration_date' => now()->addYear(),
    ]);

    Truck::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'TRK-441',
        'vin' => '1FUJGLDR5EL441441',
        'status' => 'in_service',
        'current_odometer' => 210000,
        'fuel_type' => 'diesel',
    ]);

    Truck::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'TRK-442',
        'vin' => '1FUJGLDR5EL442442',
        'status' => 'available',
        'current_odometer' => 88000,
        'fuel_type' => 'diesel',
    ]);

    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-8801',
        'customer_id' => $customer->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'driver_id' => $driver->id,
        'base_rate' => 3200,
        'fuel_surcharge' => 240,
        'total_rate' => 3440,
    ]);

    LoadStop::create([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'stop_sequence' => 1,
        'stop_type' => 'pickup',
        'facility_name' => 'Harbor DC North',
        'address_line1' => '100 Dock St',
        'city' => 'Chicago',
        'state' => 'IL',
        'postal_code' => '60601',
    ]);

    LoadStop::create([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'stop_sequence' => 2,
        'stop_type' => 'delivery',
        'facility_name' => 'Harbor DC South',
        'address_line1' => '900 Receiver Ave',
        'city' => 'Atlanta',
        'state' => 'GA',
        'postal_code' => '30301',
    ]);

    TransitException::create([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'exception_type' => TransitException::TYPE_DELAY,
        'severity' => TransitException::SEVERITY_HIGH,
        'status' => TransitException::STATUS_OPEN,
        'description' => 'Weather hold at I-65 weigh station',
        'estimated_delay_minutes' => 95,
        'created_by' => $this->operator->id,
    ]);

    Invoice::create([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'customer_id' => $customer->id,
        'invoice_number' => 'INV-202611-8801',
        'issue_date' => now()->subDays(40)->toDateString(),
        'due_date' => now()->subDays(10)->toDateString(),
        'subtotal' => 3440,
        'total_amount' => 3440,
        'balance_due' => 3440,
        'status' => Invoice::STATUS_SENT,
    ]);

    AuditLog::create([
        'organization_id' => $this->org->id,
        'actor_id' => $this->operator->id,
        'action' => 'loads.status.update',
        'auditable_type' => Load::class,
        'auditable_id' => $load->id,
        'ip_address' => '127.0.0.1',
        'created_at' => now(),
    ]);

    $response = $this->actingAs($this->operator)->get('/dashboard');

    $response->assertOk()
        ->assertSee('Elena', false)
        ->assertSee('Northline Carriers', false)
        ->assertSee('Active loads', false)
        ->assertSee('LD-202611-8801', false)
        ->assertSee('Chicago', false)
        ->assertSee('Atlanta', false)
        ->assertSee('Harbor Retail Group', false)
        ->assertSee('Weather hold at I-65 weigh station', false)
        ->assertSee('Overdue invoices', false)
        ->assertSee('$3,440.00', false)
        ->assertSee('Utilization', false)
        ->assertSee('Loads Status Update', false);
});

test('operations dashboard does not list freight belonging to another tenant', function () {
    $homeCustomer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Home Shipper',
        'status' => 'active',
    ]);

    Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-HOME-1001',
        'customer_id' => $homeCustomer->id,
        'status' => Load::STATUS_BOOKED,
        'total_rate' => 1100,
    ]);

    $foreignOrg = Organization::create([
        'name' => 'Rival Freight',
        'slug' => 'rival-freight',
        'status' => 'active',
    ]);

    $foreignCustomer = Customer::create([
        'organization_id' => $foreignOrg->id,
        'name' => 'Rival Customer',
        'status' => 'active',
    ]);

    Load::create([
        'organization_id' => $foreignOrg->id,
        'load_number' => 'LD-RIVAL-9999',
        'customer_id' => $foreignCustomer->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'total_rate' => 9900,
    ]);

    $response = $this->actingAs($this->operator)->get('/dashboard');

    $response->assertOk()
        ->assertSee('LD-HOME-1001', false)
        ->assertDontSee('LD-RIVAL-9999')
        ->assertDontSee('Rival Customer');
});

test('super admin dashboard lists provisioned tenants', function () {
    $admin = User::create([
        'organization_id' => null,
        'first_name' => 'Sable',
        'last_name' => 'Admin',
        'name' => 'Sable Admin',
        'email' => 'sable@logimind.test',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'is_super_admin' => true,
        'mfa_enabled' => true,
    ]);

    $response = $this->actingAs($admin)
        ->withSession(['mfa_verified' => true])
        ->get('/dashboard');

    $response->assertOk()
        ->assertSee('Provisioned tenants', false)
        ->assertSee('Northline Carriers', false)
        ->assertSee('334455', false);
});
