<?php

use App\Models\Customer;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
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
        'name' => 'FastFreight Carriers',
        'slug' => 'fast-freight',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->org->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->dispatcher = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Dan',
        'last_name' => 'Dispatcher',
        'name' => 'Dan Dispatcher',
        'email' => 'dan@fastfreight.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->dispatcher->roles()->attach($ownerRole->id);

    $this->customer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Acme Logistics Inc',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 50000.00,
    ]);

    $this->driver = Driver::create([
        'organization_id' => $this->org->id,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.65,
        'cdl_number' => 'CDL-998822',
        'cdl_expiration_date' => now()->addYear(),
        'medical_card_expiration_date' => now()->addYear(),
    ]);

    $this->truck = Truck::create([
        'organization_id' => $this->org->id,
        'unit_number' => '101',
        'vin' => '1FUJGLDR5EL123456',
        'status' => 'available',
        'current_odometer' => 120000,
        'fuel_type' => 'diesel',
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('LOD-01: can create load with auto-numbering, stops and commodities', function () {
    $response = $this->actingAs($this->dispatcher)->postJson('/api/v1/loads', [
        'customer_id' => $this->customer->id,
        'reference_number' => 'PO-7788',
        'equipment_type' => 'dry_van',
        'status' => 'draft',
        'base_rate' => 2400.00,
        'fuel_surcharge' => 350.00,
        'accessorial_rate' => 50.00,
        'stops' => [
            [
                'stop_sequence' => 1,
                'stop_type' => 'pickup',
                'facility_name' => 'Acme Warehouse East',
                'address_line1' => '100 Shipper Way',
                'city' => 'Chicago',
                'state' => 'IL',
                'postal_code' => '60601',
            ],
            [
                'stop_sequence' => 2,
                'stop_type' => 'delivery',
                'facility_name' => 'Consignee Central',
                'address_line1' => '500 Receiver Blvd',
                'city' => 'Atlanta',
                'state' => 'GA',
                'postal_code' => '30301',
            ],
        ],
        'commodities' => [
            [
                'description' => 'Automotive Parts',
                'weight_lbs' => 41500,
                'piece_count' => 22,
                'packaging_type' => 'pallets',
            ],
        ],
    ]);

    $response->assertStatus(201);
    $data = $response->json();

    expect($data['load_number'])->toStartWith('LD-'.date('Ym').'-');
    expect($data['total_rate'])->toEqual('2800.00');
    expect($data['status'])->toEqual('draft');

    $this->assertDatabaseHas('loads', [
        'id' => $data['id'],
        'organization_id' => $this->org->id,
        'customer_id' => $this->customer->id,
        'load_number' => $data['load_number'],
    ]);

    $this->assertDatabaseHas('load_stops', [
        'load_id' => $data['id'],
        'facility_name' => 'Acme Warehouse East',
        'stop_type' => 'pickup',
    ]);

    $this->assertDatabaseHas('load_status_history', [
        'load_id' => $data['id'],
        'to_status' => 'draft',
    ]);
});

test('LOD-03 & BR-004: follows valid 20-state machine path from draft to paid', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0001',
        'customer_id' => $this->customer->id,
        'status' => 'draft',
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $validProgression = [
        'booked',
        'planned',
        'assigned',
        'dispatched',
        'en_route_to_pickup',
        'at_pickup',
        'loaded',
        'in_transit',
        'at_delivery',
        'delivered',
        'pod_received',
        'pod_verified',
        'ready_to_invoice',
        'invoiced',
        'paid',
    ];

    foreach ($validProgression as $targetStatus) {
        $res = $this->actingAs($this->dispatcher)->postJson("/api/v1/loads/{$load->id}/status", [
            'status' => $targetStatus,
            'reason' => "Testing transition to {$targetStatus}",
        ]);

        $res->assertStatus(200);
        expect($res->json('load.status'))->toEqual($targetStatus);
        $load->refresh();
    }

    expect($load->status)->toEqual('paid');
    expect($load->is_pod_verified)->toBeTrue();

    // Verify audit log
    $this->assertDatabaseHas('audit_logs', [
        'auditable_type' => Load::class,
        'auditable_id' => $load->id,
        'action' => 'load.status_changed',
    ]);
});

test('LOD-03 & BR-004: rejects illegal transition with 422 and allowed transitions set', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0002',
        'customer_id' => $this->customer->id,
        'status' => 'booked',
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    // Booked directly to Dispatched is forbidden! (Must go to Planned)
    $response = $this->actingAs($this->dispatcher)->postJson("/api/v1/loads/{$load->id}/status", [
        'status' => 'dispatched',
    ]);

    $response->assertStatus(422);
    $response->assertJsonStructure(['message', 'errors', 'allowed_transitions']);
    expect($response->json('allowed_transitions'))->toContain('planned', 'cancelled');
    expect($response->json('allowed_transitions'))->not->toContain('dispatched');

    // Confirm database status was not changed
    $load->refresh();
    expect($load->status)->toEqual('booked');
});

test('LOD-03 & BR-004: cannot transition out of terminal state paid', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0003',
        'customer_id' => $this->customer->id,
        'status' => 'paid',
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $response = $this->actingAs($this->dispatcher)->postJson("/api/v1/loads/{$load->id}/status", [
        'status' => 'draft',
    ]);

    $response->assertStatus(422);
    expect($response->json('allowed_transitions'))->toBeEmpty();
});

test('LOD-03: exception transition records previous status and allows return', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0004',
        'customer_id' => $this->customer->id,
        'status' => 'in_transit',
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    // Move to exception
    $res1 = $this->actingAs($this->dispatcher)->postJson("/api/v1/loads/{$load->id}/status", [
        'status' => 'exception',
        'reason' => 'Severe weather blizzard delay',
    ]);

    $res1->assertStatus(200);
    $load->refresh();
    expect($load->status)->toEqual('exception');
    expect($load->previous_status)->toEqual('in_transit');

    // Allowed from exception: in_transit or cancelled
    $res2 = $this->actingAs($this->dispatcher)->getJson("/api/v1/loads/{$load->id}");
    expect($res2->json('allowed_transitions'))->toContain('in_transit', 'cancelled');

    // Return to in_transit
    $res3 = $this->actingAs($this->dispatcher)->postJson("/api/v1/loads/{$load->id}/status", [
        'status' => 'in_transit',
        'reason' => 'Highway reopened',
    ]);

    $res3->assertStatus(200);
    $load->refresh();
    expect($load->status)->toEqual('in_transit');
});

test('LOD-02: cannot edit load details once invoiced', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0005',
        'customer_id' => $this->customer->id,
        'status' => 'invoiced',
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $response = $this->actingAs($this->dispatcher)->putJson("/api/v1/loads/{$load->id}", [
        'customer_id' => $this->customer->id,
        'equipment_type' => 'reefer',
        'base_rate' => 3000.00,
    ]);

    $response->assertStatus(422);
});
