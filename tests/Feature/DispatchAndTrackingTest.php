<?php

use App\Models\Customer;
use App\Models\Dispatch;
use App\Models\Driver;
use App\Models\Geofence;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\Trailer;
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
        'name' => 'SwiftLine Express',
        'slug' => 'swiftline-dispatch',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->org->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->dispatcher = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Dave',
        'last_name' => 'Dispatcher',
        'name' => 'Dave Dispatcher',
        'email' => 'dave@swiftline.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->dispatcher->roles()->attach($ownerRole->id);

    $this->customer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Continental Freight Corp',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 50000.00,
    ]);

    $this->driverA = Driver::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Alex',
        'last_name' => 'Armstrong',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.65,
        'cdl_number' => 'CDL-ALEX-1',
        'cdl_expiration_date' => now()->addMonths(8),
        'medical_card_expiration_date' => now()->addMonths(8),
    ]);

    $this->truck = Truck::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'TRK-201',
        'vin' => '1FUJGLDR5EL888888',
        'status' => 'available',
        'current_odometer' => 140000,
        'fuel_type' => 'diesel',
    ]);

    $this->trailer = Trailer::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'TLR-5301',
        'trailer_type' => 'dry_van',
        'length_feet' => 53,
        'status' => 'available',
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('DSP-01: can assign driver, truck, and trailer to a planned load', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0101',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_PLANNED,
        'equipment_type' => 'dry_van',
        'base_rate' => 2200.00,
        'total_rate' => 2200.00,
    ]);

    $response = $this->actingAs($this->dispatcher)->postJson('/api/v1/dispatch/assign', [
        'load_id' => $load->id,
        'driver_id' => $this->driverA->id,
        'truck_id' => $this->truck->id,
        'trailer_id' => $this->trailer->id,
        'dispatch_immediately' => false,
    ]);

    $response->assertStatus(200);

    $load->refresh();
    expect($load->status)->toEqual(Load::STATUS_ASSIGNED);
    expect($load->driver_id)->toEqual($this->driverA->id);
    expect($load->truck_id)->toEqual($this->truck->id);

    $this->assertDatabaseHas('dispatches', [
        'load_id' => $load->id,
        'driver_id' => $this->driverA->id,
        'truck_id' => $this->truck->id,
        'status' => Dispatch::STATUS_ACTIVE,
    ]);

    $this->assertDatabaseHas('driver_assignments', [
        'load_id' => $load->id,
        'driver_id' => $this->driverA->id,
        'assignment_role' => 'primary',
    ]);
});

test('DSP-01 & BR-002: attempting to assign an already engaged driver returns 409 Conflict', function () {
    // Load 1 is active with Driver A
    Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0102',
        'customer_id' => $this->customer->id,
        'driver_id' => $this->driverA->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'equipment_type' => 'dry_van',
        'base_rate' => 2200.00,
        'total_rate' => 2200.00,
    ]);

    // Load 2 attempts to assign Driver A
    $load2 = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0103',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_PLANNED,
        'equipment_type' => 'dry_van',
        'base_rate' => 1900.00,
        'total_rate' => 1900.00,
    ]);

    $response = $this->actingAs($this->dispatcher)->postJson('/api/v1/dispatch/assign', [
        'load_id' => $load2->id,
        'driver_id' => $this->driverA->id,
        'truck_id' => $this->truck->id,
    ]);

    $response->assertStatus(409);
    $response->assertJsonValidationErrors('driver_id');
    expect($response->json('errors.driver_id.0'))->toContain('BR-002 Conflict');

    $load2->refresh();
    expect($load2->driver_id)->toBeNull();
    expect($load2->status)->toEqual(Load::STATUS_PLANNED);
});

test('DSP-01 & BR-003: expired CDL blocks assignment with 409 unless supervisor override provided', function () {
    $expiredDriver = Driver::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Expired',
        'last_name' => 'CDLDriver',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.60,
        'cdl_number' => 'CDL-EXPIRED',
        'cdl_expiration_date' => now()->subDay(), // Expired yesterday
        'medical_card_expiration_date' => now()->addMonths(6),
    ]);

    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0104',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_PLANNED,
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    // 1. Without supervisor override reason: BLOCKED
    $resBlocked = $this->actingAs($this->dispatcher)->postJson('/api/v1/dispatch/assign', [
        'load_id' => $load->id,
        'driver_id' => $expiredDriver->id,
        'truck_id' => $this->truck->id,
    ]);

    $resBlocked->assertStatus(409);
    expect($resBlocked->json('errors.driver_id.0'))->toContain('BR-003');

    // 2. With supervisor override reason: ALLOWED (and audited)
    $resAllowed = $this->actingAs($this->dispatcher)->postJson('/api/v1/dispatch/assign', [
        'load_id' => $load->id,
        'driver_id' => $expiredDriver->id,
        'truck_id' => $this->truck->id,
        'safety_override_reason' => 'State DMV temporary license extension receipt verified',
    ]);

    $resAllowed->assertStatus(200);

    $this->assertDatabaseHas('dispatches', [
        'load_id' => $load->id,
        'driver_id' => $expiredDriver->id,
        'has_safety_override' => true,
        'safety_override_reason' => 'State DMV temporary license extension receipt verified',
    ]);
});

test('DSP-02: can revert assignment back to Planned and release equipment', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0105',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_PLANNED,
        'equipment_type' => 'dry_van',
        'base_rate' => 2100.00,
        'total_rate' => 2100.00,
    ]);

    // First assign
    $this->actingAs($this->dispatcher)->postJson('/api/v1/dispatch/assign', [
        'load_id' => $load->id,
        'driver_id' => $this->driverA->id,
        'truck_id' => $this->truck->id,
        'trailer_id' => $this->trailer->id,
    ]);

    $load->refresh();
    expect($load->status)->toEqual(Load::STATUS_ASSIGNED);

    // Now revert
    $revertRes = $this->actingAs($this->dispatcher)->postJson("/api/v1/dispatch/{$load->id}/revert", [
        'reason' => 'Customer rescheduled shipping date',
    ]);

    $revertRes->assertStatus(200);

    $load->refresh();
    expect($load->status)->toEqual(Load::STATUS_PLANNED);
    expect($load->driver_id)->toBeNull();
    expect($load->truck_id)->toBeNull();

    $this->assertDatabaseHas('dispatches', [
        'load_id' => $load->id,
        'status' => Dispatch::STATUS_REVERTED,
    ]);

    expect($this->truck->fresh()->status)->toEqual('available');
    expect($this->trailer->fresh()->status)->toEqual('available');
});

test('TRC-01 & TRC-02: records GPS ping, triggers geofence entry and retrieves breadcrumb history', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0106',
        'customer_id' => $this->customer->id,
        'driver_id' => $this->driverA->id,
        'truck_id' => $this->truck->id,
        'status' => Load::STATUS_EN_ROUTE_TO_PICKUP,
        'equipment_type' => 'dry_van',
        'base_rate' => 2500.00,
        'total_rate' => 2500.00,
    ]);

    $pickupStop = $load->stops()->create([
        'organization_id' => $this->org->id,
        'stop_sequence' => 1,
        'stop_type' => 'pickup',
        'facility_name' => 'Chicago Cold Terminal',
        'address_line1' => '100 Terminal Rd',
        'city' => 'Chicago',
        'state' => 'IL',
        'postal_code' => '60601',
        'status' => 'pending',
    ]);

    // Create a geofence around the terminal (Chicago: 41.8781, -87.6298)
    Geofence::create([
        'organization_id' => $this->org->id,
        'name' => 'Chicago Terminal Geofence',
        'latitude' => 41.8781,
        'longitude' => -87.6298,
        'radius_meters' => 1000,
        'is_active' => true,
    ]);

    // Driver sends ping from inside geofence (41.8782, -87.6299)
    $pingResponse = $this->actingAs($this->dispatcher)->postJson('/api/v1/tracking/ping', [
        'load_id' => $load->id,
        'driver_id' => $this->driverA->id,
        'truck_id' => $this->truck->id,
        'latitude' => 41.8782,
        'longitude' => -87.6299,
        'speed_mph' => 25.0,
        'odometer_miles' => 140050,
    ]);

    $pingResponse->assertStatus(201);
    expect($pingResponse->json('geofence.geofence_name'))->toEqual('Chicago Terminal Geofence');

    // Confirm tracking event saved
    $this->assertDatabaseHas('tracking_events', [
        'load_id' => $load->id,
        'driver_id' => $this->driverA->id,
        'odometer_miles' => 140050,
    ]);

    // Confirm truck odometer updated
    expect($this->truck->fresh()->current_odometer)->toEqual(140050);

    // Breadcrumbs retrieval (TRC-02)
    $bcResponse = $this->actingAs($this->dispatcher)->getJson("/api/v1/tracking/loads/{$load->id}/breadcrumbs");
    $bcResponse->assertStatus(200);
    expect($bcResponse->json('count'))->toBeGreaterThanOrEqual(1);
});

test('EXC-01: can log and resolve transit exceptions', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0107',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'equipment_type' => 'dry_van',
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    // Log breakdown exception with load status update
    $excResponse = $this->actingAs($this->dispatcher)->postJson('/api/v1/exceptions', [
        'load_id' => $load->id,
        'exception_type' => 'breakdown',
        'severity' => 'critical',
        'description' => 'Tire blowout on I-80 Milepost 142',
        'estimated_delay_minutes' => 90,
        'update_load_status' => true,
    ]);

    $excResponse->assertStatus(201);
    $excId = $excResponse->json('id');

    $load->refresh();
    expect($load->status)->toEqual(Load::STATUS_EXCEPTION);
    expect($load->previous_status)->toEqual(Load::STATUS_IN_TRANSIT);

    // Resolve exception
    $resolveResponse = $this->actingAs($this->dispatcher)->postJson("/api/v1/exceptions/{$excId}/resolve", [
        'action_taken' => 'Roadside tire service replaced drive tire, vehicle safe to roll',
        'restore_load_status' => true,
    ]);

    $resolveResponse->assertStatus(200);

    $exception = TransitException::find($excId);
    expect($exception->status)->toEqual(TransitException::STATUS_RESOLVED);
    expect($exception->resolved_by)->toEqual($this->dispatcher->id);

    $load->refresh();
    expect($load->status)->toEqual(Load::STATUS_IN_TRANSIT);
});
