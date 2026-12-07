<?php

use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverMobileSession;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\PortalUser;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Summit Freight Lines',
        'slug' => 'summit-freight',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->org->id]);

    $driverRole = Role::where('slug', 'driver')->first();

    // Driver User
    $this->driverUser = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Dan',
        'last_name' => 'Driver',
        'name' => 'Dan Driver',
        'email' => 'dan.driver@summitfreight.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->driverUser->roles()->attach($driverRole->id);

    $this->driver = Driver::create([
        'organization_id' => $this->org->id,
        'user_id' => $this->driverUser->id,
        'first_name' => 'Dan',
        'last_name' => 'Driver',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.65,
        'cdl_number' => 'CDL-DAN-1',
        'cdl_expiration_date' => now()->addYear(),
        'medical_card_expiration_date' => now()->addYear(),
    ]);

    // Customers A & B
    $this->customerA = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Customer A Shippers',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 50000.00,
    ]);

    $this->customerB = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Customer B Manufacturers',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 50000.00,
    ]);

    // Portal User for Customer A
    $this->portalUserA = PortalUser::create([
        'organization_id' => $this->org->id,
        'customer_id' => $this->customerA->id,
        'first_name' => 'Sara',
        'last_name' => 'Shipper',
        'email' => 'sara@customera.com',
        'password' => 'Secret123!', // Hashed automatically
        'portal_type' => PortalUser::TYPE_SHIPPER,
        'status' => PortalUser::STATUS_ACTIVE,
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('DRV-M01 & DRV-M02: driver can view active load on PWA and execute tactile stop actions', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0301',
        'customer_id' => $this->customerA->id,
        'driver_id' => $this->driver->id,
        'status' => Load::STATUS_DISPATCHED,
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $pickupStop = $load->stops()->create([
        'organization_id' => $this->org->id,
        'stop_sequence' => 1,
        'stop_type' => 'pickup',
        'facility_name' => 'Warehouse Alpha',
        'address_line1' => '100 Terminal Way',
        'city' => 'Chicago',
        'state' => 'IL',
        'postal_code' => '60601',
        'status' => 'pending',
    ]);

    // 1. Driver visits /driver/app
    $appRes = $this->actingAs($this->driverUser)->get('/driver/app');
    $appRes->assertStatus(200);
    $appRes->assertSee('LD-202611-0301');
    $appRes->assertSee('Warehouse Alpha');

    // 2. Driver taps "En Route to Pickup"
    $actionRes1 = $this->actingAs($this->driverUser)->postJson("/driver/loads/{$load->id}/stop-action", [
        'action' => 'en_route_pickup',
        'stop_id' => $pickupStop->id,
        'latitude' => 41.8781,
        'longitude' => -87.6298,
    ]);

    $actionRes1->assertStatus(200);
    expect($load->fresh()->status)->toEqual(Load::STATUS_EN_ROUTE_TO_PICKUP);
    expect($pickupStop->fresh()->status)->toEqual('en_route');

    // 3. Driver taps "Arrived at Pickup Facility"
    $actionRes2 = $this->actingAs($this->driverUser)->postJson("/driver/loads/{$load->id}/stop-action", [
        'action' => 'arrive_pickup',
        'stop_id' => $pickupStop->id,
        'latitude' => 41.8782,
        'longitude' => -87.6299,
    ]);

    $actionRes2->assertStatus(200);
    expect($load->fresh()->status)->toEqual(Load::STATUS_AT_PICKUP);
    expect($pickupStop->fresh()->status)->toEqual('arrived');
    expect($pickupStop->fresh()->actual_arrival_at)->not->toBeNull();
});

test('DRV-M03 & SCR-101: driver can upload camera photo of signed POD and advance load to POD Received', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0302',
        'customer_id' => $this->customerA->id,
        'driver_id' => $this->driver->id,
        'status' => Load::STATUS_DELIVERED,
        'equipment_type' => 'dry_van',
        'base_rate' => 2200.00,
        'total_rate' => 2200.00,
    ]);

    $file = UploadedFile::fake()->image('camera_pod_photo.jpg', 800, 600);

    $response = $this->actingAs($this->driverUser)->postJson("/driver/loads/{$load->id}/upload-pod", [
        'file' => $file,
        'category' => 'proof_of_delivery',
    ]);

    $response->assertStatus(201);

    expect($load->fresh()->status)->toEqual(Load::STATUS_POD_RECEIVED);

    $this->assertDatabaseHas('documents', [
        'organization_id' => $this->org->id,
        'documentable_id' => $load->id,
        'category' => 'proof_of_delivery',
        'file_name' => 'camera_pod_photo.jpg',
    ]);
});

test('driver offline dead zone event queue syncs idempotently without data loss', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0303',
        'customer_id' => $this->customerA->id,
        'driver_id' => $this->driver->id,
        'status' => Load::STATUS_DISPATCHED,
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $stop = $load->stops()->create([
        'organization_id' => $this->org->id,
        'stop_sequence' => 1,
        'stop_type' => 'pickup',
        'facility_name' => 'Rural Grain Silo',
        'address_line1' => 'Rural Route 4',
        'city' => 'Peoria',
        'state' => 'IL',
        'postal_code' => '61601',
        'status' => 'pending',
    ]);

    $idemKey1 = 'OFFL-KEY-001';
    $idemKey2 = 'OFFL-KEY-002';

    $offlineEvents = [
        [
            'event_type' => 'stop_action',
            'load_id' => $load->id,
            'stop_id' => $stop->id,
            'idempotency_key' => $idemKey1,
            'client_timestamp' => now()->subMinutes(10)->toIso8601String(),
            'payload' => [
                'action' => 'en_route_pickup',
                'latitude' => 40.6936,
                'longitude' => -89.5890,
            ],
        ],
        [
            'event_type' => 'gps_ping',
            'load_id' => $load->id,
            'idempotency_key' => $idemKey2,
            'client_timestamp' => now()->subMinutes(5)->toIso8601String(),
            'payload' => [
                'latitude' => 40.7000,
                'longitude' => -89.6000,
                'speed_mph' => 52.5,
            ],
        ],
    ];

    // Sync batch
    $syncRes = $this->actingAs($this->driverUser)->postJson('/driver/sync-offline', [
        'driver_id' => $this->driver->id,
        'events' => $offlineEvents,
    ]);

    $syncRes->assertStatus(200);
    expect($syncRes->json('synced_count'))->toEqual(2);

    expect($load->fresh()->status)->toEqual(Load::STATUS_EN_ROUTE_TO_PICKUP);

    $this->assertDatabaseHas('driver_offline_events', [
        'idempotency_key' => $idemKey1,
        'driver_id' => $this->driver->id,
    ]);

    $this->assertDatabaseHas('driver_offline_events', [
        'idempotency_key' => $idemKey2,
        'driver_id' => $this->driver->id,
    ]);

    // Resending duplicate batch is handled idempotently
    $duplicateRes = $this->actingAs($this->driverUser)->postJson('/driver/sync-offline', [
        'driver_id' => $this->driver->id,
        'events' => $offlineEvents,
    ]);

    $duplicateRes->assertStatus(200);
    expect($duplicateRes->json('synced_count'))->toEqual(0);
});

test('driver mobile heartbeat updates online session and coordinates', function () {
    $response = $this->actingAs($this->driverUser)->postJson('/driver/heartbeat', [
        'driver_id' => $this->driver->id,
        'latitude' => 41.8800,
        'longitude' => -87.6300,
        'device_id' => 'IPHONE-15-PRO-MAX',
    ]);

    $response->assertStatus(200);
    expect($response->json('status'))->toEqual('online');

    $session = DriverMobileSession::where('driver_id', $this->driver->id)->first();
    expect($session)->not->toBeNull();
    expect($session->is_online)->toBeTrue();
    expect((float) $session->last_latitude)->toEqual(41.8800000);
});

test('POR-01 & SCR-110: shipper portal authentication and strict customer load isolation', function () {
    // Load for Customer A
    $loadA = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0304',
        'customer_id' => $this->customerA->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'equipment_type' => 'dry_van',
        'base_rate' => 2500.00,
        'total_rate' => 2500.00,
    ]);

    // Load for Customer B
    $loadB = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0305',
        'customer_id' => $this->customerB->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'equipment_type' => 'reefer',
        'base_rate' => 3100.00,
        'total_rate' => 3100.00,
    ]);

    // 1. Authenticate portal user via /portal/login
    $loginRes = $this->post('/portal/login', [
        'email' => 'sara@customera.com',
        'password' => 'Secret123!',
    ]);

    $loginRes->assertRedirect(route('portal.shipper.loads'));

    // 2. Shipper A visits /portal/shipper/loads: sees Customer A load, NEVER sees Customer B load
    $shipperDashboard = $this->get('/portal/shipper/loads');
    $shipperDashboard->assertStatus(200);
    $shipperDashboard->assertSee('LD-202611-0304');
    $shipperDashboard->assertDontSee('LD-202611-0305');

    // 3. Direct access to Customer A load: 200 OK
    $viewLoadA = $this->get("/portal/shipper/loads/{$loadA->id}");
    $viewLoadA->assertStatus(200);

    // 4. Cross-customer isolation gate: Shipper A accessing Customer B load gets 404
    $viewLoadB = $this->get("/portal/shipper/loads/{$loadB->id}");
    $viewLoadB->assertStatus(404);

    // Verify activity logged
    $this->assertDatabaseHas('portal_activity_logs', [
        'portal_user_id' => $this->portalUserA->id,
        'action' => 'track_shipment',
        'resource_id' => $loadA->id,
    ]);
});
