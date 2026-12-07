<?php

use App\Models\Driver;
use App\Models\InspectionDefect;
use App\Models\MaintenanceSchedule;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\Trailer;
use App\Models\Truck;
use App\Models\User;
use App\Models\VehicleInspection;
use App\Models\WorkOrder;
use App\Services\MaintenanceAndSafetyService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Titan Fleet & Safety Corp',
        'slug' => 'titan-fleet',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->org->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->safetyDirector = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Stanley',
        'last_name' => 'Safety',
        'name' => 'Stanley Safety',
        'email' => 'stanley@titanfleet.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->safetyDirector->roles()->attach($ownerRole->id);

    $this->truck = Truck::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'TRK-501',
        'vin' => '1FUJGLDR5EL555555',
        'status' => 'available',
        'current_odometer' => 200000,
        'fuel_type' => 'diesel',
    ]);

    $this->trailer = Trailer::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'TLR-5399',
        'trailer_type' => 'dry_van',
        'length_feet' => 53,
        'status' => 'available',
    ]);

    $this->driver = Driver::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Dennis',
        'last_name' => 'Driver',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.68,
        'cdl_number' => 'CDL-DENNIS-1',
        'cdl_expiration_date' => now()->addYear(),
        'medical_card_expiration_date' => now()->addYear(),
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('MNT-01 & MNT-02: can create work order with parts and complete it', function () {
    // 1. Create work order
    $response = $this->actingAs($this->safetyDirector)->postJson('/api/v1/maintenance/work-orders', [
        'truck_id' => $this->truck->id,
        'priority' => 'high',
        'maintenance_type' => 'preventative',
        'description' => 'Scheduled 200k mile B-Service (Oil, Filters, Coolant)',
        'vendor_or_shop_name' => 'Titan Internal Fleet Shop',
        'items' => [
            ['item_type' => 'part', 'description' => '15W-40 Synthetic Blend Engine Oil (10 Gal)', 'quantity' => 10, 'unit_cost' => 22.50],
            ['item_type' => 'part', 'description' => 'Lube & Fuel Filter Kit', 'quantity' => 1, 'unit_cost' => 75.00],
            ['item_type' => 'labor', 'description' => 'Certified Diesel Mechanic Labor (Hours)', 'quantity' => 3.5, 'unit_cost' => 110.00],
        ],
    ]);

    $response->assertStatus(201);
    $woData = $response->json('work_order');
    expect($woData['work_order_number'])->toStartWith('WO-'.date('Ym').'-');

    // Total cost: (10 * 22.50) + 75 + (3.5 * 110) = 225 + 75 + 385 = 685.00
    expect($woData['total_cost'])->toEqual('685.00');

    // High priority flagged truck as in_maintenance (BR-014)
    expect($this->truck->fresh()->status)->toEqual('in_maintenance');

    $woId = $woData['id'];

    // 2. Complete work order (MNT-02)
    $completeRes = $this->actingAs($this->safetyDirector)->postJson("/api/v1/maintenance/work-orders/{$woId}/complete", [
        'notes' => 'Service completed, all fluid levels topped off, road tested satisfactory',
    ]);

    $completeRes->assertStatus(200);

    $workOrder = WorkOrder::find($woId);
    expect($workOrder->status)->toEqual(WorkOrder::STATUS_COMPLETED);
    expect($workOrder->completed_by)->toEqual($this->safetyDirector->id);

    // Truck restored to available
    expect($this->truck->fresh()->status)->toEqual('available');

    // Financial transaction audit logged (BR-010)
    $this->assertDatabaseHas('financial_transactions', [
        'reference_id' => $woId,
        'transaction_type' => 'adjustment',
    ]);
});

test('INS-01 & BR-014: DVIR with critical defect automatically flags truck Out of Service', function () {
    expect($this->truck->status)->toEqual('available');

    // Log pre-trip inspection with critical out-of-service defect (brakes failure)
    $response = $this->actingAs($this->safetyDirector)->postJson('/api/v1/safety/dvir', [
        'driver_id' => $this->driver->id,
        'truck_id' => $this->truck->id,
        'inspection_type' => 'pre_trip',
        'odometer_reading' => 200500,
        'defects' => [
            [
                'component' => 'brakes',
                'severity' => 'critical_out_of_service',
                'description' => 'Air brake line audible leak on drive axle, pressure drops below 80 psi',
            ],
        ],
    ]);

    $response->assertStatus(201);
    $dvirData = $response->json('inspection');

    expect($dvirData['condition_status'])->toEqual('defects_uncorrected');
    expect($dvirData['has_critical_defects'])->toBeTrue();

    // BR-014: Truck is automatically locked Out of Service!
    expect($this->truck->fresh()->status)->toEqual('out_of_service');

    $defectId = $dvirData['defects'][0]['id'];

    // Mechanic corrects defect and certifies repair
    $defect = InspectionDefect::find($defectId);
    $correctRes = $this->actingAs($this->safetyDirector)->postJson("/api/v1/safety/dvir/defects/{$defect->id}/correct", [
        'mechanic_signature_name' => 'Certified Master Mechanic Joe',
    ]);

    $correctRes->assertStatus(200);

    $inspection = VehicleInspection::find($dvirData['id']);
    expect($inspection->condition_status)->toEqual(VehicleInspection::CONDITION_DEFECTS_CORRECTED);
    expect($inspection->mechanic_signature_name)->toEqual('Certified Master Mechanic Joe');

    // Truck automatically restored to available!
    expect($this->truck->fresh()->status)->toEqual('available');
});

test('SAF-01: collision safety incident flags truck out of service and logs incident number', function () {
    $response = $this->actingAs($this->safetyDirector)->postJson('/api/v1/safety/incidents', [
        'driver_id' => $this->driver->id,
        'truck_id' => $this->truck->id,
        'incident_type' => 'collision',
        'severity' => 'critical_dot_recordable',
        'incident_date' => now()->toDateTimeString(),
        'location' => 'I-90 Eastbound Milepost 28',
        'city' => 'Cleveland',
        'state' => 'OH',
        'police_report_number' => 'OH-HWY-99881',
        'issuing_agency' => 'Ohio State Highway Patrol',
        'is_dot_recordable' => true,
        'claim_cost_estimate' => 15000.00,
        'description' => 'Rear-end collision in stop-and-go highway traffic. Front bumper and radiator damaged.',
    ]);

    $response->assertStatus(201);
    $incData = $response->json('incident');

    expect($incData['incident_number'])->toStartWith('SAF-'.date('Ym').'-');
    expect($incData['is_dot_recordable'])->toBeTrue();

    // Collision flagged damaged truck out of service
    expect($this->truck->fresh()->status)->toEqual('out_of_service');
});

test('SAF-01: failed drug test automatically suspends driver', function () {
    expect($this->driver->status)->toEqual('active');

    $response = $this->actingAs($this->safetyDirector)->postJson('/api/v1/safety/drug-tests', [
        'driver_id' => $this->driver->id,
        'test_type' => 'random',
        'test_date' => now()->toDateString(),
        'result' => 'positive', // Failed drug test
        'testing_lab_name' => 'Quest Diagnostics DOT Lab',
        'clearinghouse_reported' => true,
        'notes' => 'MRO verified positive for controlled substance',
    ]);

    $response->assertStatus(201);

    // Driver automatically suspended!
    expect($this->driver->fresh()->status)->toEqual('suspended');
});

test('BR-014: overdue maintenance schedule scan flags overdue and marks truck in_maintenance', function () {
    expect($this->truck->status)->toEqual('available');

    // Create schedule with next_service_odometer of 190,000 miles (truck current is 200,000)
    $schedule = MaintenanceSchedule::create([
        'organization_id' => $this->org->id,
        'truck_id' => $this->truck->id,
        'service_name' => 'Transmission Fluid Flush',
        'interval_miles' => 50000,
        'next_service_odometer' => 190000,
        'is_overdue' => false,
        'status' => 'active',
    ]);

    $service = app(MaintenanceAndSafetyService::class);
    $flaggedCount = $service->checkAndFlagOverdueSchedules($this->org->id);

    expect($flaggedCount)->toBeGreaterThanOrEqual(1);
    expect($schedule->fresh()->is_overdue)->toBeTrue();

    // Truck status changed to in_maintenance per BR-014
    expect($this->truck->fresh()->status)->toEqual('in_maintenance');
});
