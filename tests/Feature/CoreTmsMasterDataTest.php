<?php

use App\Models\Customer;
use App\Models\Driver;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\Trailer;
use App\Models\Truck;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->orgA = Organization::create([
        'name' => 'Org A Logistics',
        'slug' => 'org-a-tms',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->orgA->id]);

    $this->orgB = Organization::create([
        'name' => 'Org B Freight',
        'slug' => 'org-b-tms',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->orgB->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->userA = User::create([
        'organization_id' => $this->orgA->id,
        'first_name' => 'Alice',
        'last_name' => 'Alpha',
        'name' => 'Alice Alpha',
        'email' => 'alice@orga.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->userA->roles()->attach($ownerRole->id);

    $this->userB = User::create([
        'organization_id' => $this->orgB->id,
        'first_name' => 'Bob',
        'last_name' => 'Bravo',
        'name' => 'Bob Bravo',
        'email' => 'bob@orgb.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->userB->roles()->attach($ownerRole->id);

    $this->withSession(['mfa_verified' => true]);
});

test('CUS-01: can create and view customer, and tenant isolation blocks cross-tenant access', function () {
    $custA = Customer::create([
        'organization_id' => $this->orgA->id,
        'name' => 'Org A Exclusive Shipper',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 20000.00,
    ]);

    // User A can view Customer A
    $responseA = $this->actingAs($this->userA)->getJson("/api/v1/customers/{$custA->id}");
    $responseA->assertStatus(200);
    expect($responseA->json('name'))->toEqual('Org A Exclusive Shipper');

    // User B attempting to view Customer A gets 404 (BR-001)
    $responseB = $this->actingAs($this->userB)->getJson("/api/v1/customers/{$custA->id}");
    $responseB->assertStatus(404);
});

test('DRV-01: checks driver CDL and medical card compliance status', function () {
    // Valid driver
    $validDriver = Driver::create([
        'organization_id' => $this->orgA->id,
        'first_name' => 'Valid',
        'last_name' => 'Driver',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.60,
        'cdl_number' => 'CDL-VALID-1',
        'cdl_expiration_date' => now()->addMonths(6),
        'medical_card_expiration_date' => now()->addMonths(6),
    ]);

    expect($validDriver->isComplianceValid())->toBeTrue();

    // Expired CDL driver
    $expiredDriver = Driver::create([
        'organization_id' => $this->orgA->id,
        'first_name' => 'Expired',
        'last_name' => 'Driver',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.60,
        'cdl_number' => 'CDL-EXP-1',
        'cdl_expiration_date' => now()->subDay(), // Expired yesterday
        'medical_card_expiration_date' => now()->addMonths(6),
    ]);

    expect($expiredDriver->isComplianceValid())->toBeFalse();
});

test('TRK-01: can create truck and trailer with unique unit number per organization', function () {
    $truck = Truck::create([
        'organization_id' => $this->orgA->id,
        'unit_number' => 'T-100',
        'vin' => '1FUJGLDR5EL999999',
        'truck_type' => 'semi_tractor',
        'current_odometer' => 50000,
        'status' => 'available',
    ]);

    $trailer = Trailer::create([
        'organization_id' => $this->orgA->id,
        'unit_number' => 'TR-5301',
        'trailer_type' => 'dry_van',
        'length_feet' => 53,
        'status' => 'available',
    ]);

    expect($truck->isAvailable())->toBeTrue();
    expect($trailer->isAvailable())->toBeTrue();

    // Cross-tenant access blocked
    $res = $this->actingAs($this->userB)->getJson("/api/v1/fleet/trucks/{$truck->id}");
    $res->assertStatus(404);
});
