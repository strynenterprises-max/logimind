<?php

use App\Models\Customer;
use App\Models\EdiPartner;
use App\Models\EdiTransaction;
use App\Models\EldIntegration;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\Truck;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Services\EdiParserService;
use App\Services\WebhookService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Gateway Logistics Enterprise',
        'slug' => 'gateway-logistics',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->org->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->adminUser = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Ian',
        'last_name' => 'Integrations',
        'name' => 'Ian Integrations',
        'email' => 'ian@gatewaylogistics.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->adminUser->roles()->attach($ownerRole->id);

    // EDI Trading Partner
    $this->partner = EdiPartner::create([
        'organization_id' => $this->org->id,
        'partner_name' => 'C.H. Robinson Worldwide',
        'partner_code' => 'CH_ROBINSON',
        'isa_sender_id' => 'CHROBINSON',
        'isa_receiver_id' => 'LOGIMIND',
        'gs_sender_id' => 'CHROBINSON',
        'gs_receiver_id' => 'LOGIMIND',
        'auto_ack_997' => true,
        'auto_accept_204' => true,
        'status' => 'active',
    ]);

    $this->truck = Truck::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'ELD-100',
        'vin' => '1FUJGLDR5EL112233',
        'status' => 'available',
        'current_odometer' => 150000,
        'fuel_type' => 'diesel',
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('EDI-01: can ingest inbound EDI 204 load tender, creates load and auto-generates 997 ack', function () {
    $x12Payload = 'ISA*00*          *00*          *ZZ*CHROBINSON     *ZZ*LOGIMIND       *261114*1530*U*00401*000001024*0*P*>~'
        .'GS*SM*CHROBINSON*LOGIMIND*20261114*1530*1024*X*004010~'
        .'ST*204*1024~'
        .'B2**CHROBINSON**PO-CHR-991122**PP~'
        .'MS3*TL*B*TF~'
        .'N1*SH*Kraft Foods Distribution~'
        .'N3*100 Kraft Way~'
        .'N4*Chicago*IL*60601~'
        .'S5*1*LD~'
        .'N1*CN*Target Regional DC 42~'
        .'N3*500 Target Blvd~'
        .'N4*Atlanta*GA*30301~'
        .'S5*2*UL~'
        .'OID*42000*LB~'
        .'SE*12*1024~'
        .'GE*1*1024~'
        .'IEA*1*000001024~';

    $response = $this->postJson("/api/v1/edi/inbound/{$this->partner->partner_code}", [
        'edi_content' => $x12Payload,
    ]);

    $response->assertStatus(200);
    $data = $response->json();

    expect($data['transaction_id'])->not->toBeNull();
    expect($data['control_number'])->toEqual('1024');
    expect($data['status'])->toEqual(EdiTransaction::STATUS_PROCESSED);
    expect($data['load_id'])->not->toBeNull();
    expect($data['ack_content'])->toContain('ST*997*');

    // Confirm Load was automatically created in Booked status (auto_accept_204 enabled)
    $load = Load::find($data['load_id']);
    expect($load)->not->toBeNull();
    expect($load->status)->toEqual(Load::STATUS_BOOKED);
    expect($load->reference_number)->toEqual('PO-CHR-991122');
    expect($load->stops()->count())->toBeGreaterThanOrEqual(2);

    // Confirm 997 Functional Acknowledgment was generated
    $this->assertDatabaseHas('edi_transactions', [
        'organization_id' => $this->org->id,
        'transaction_set' => '997',
        'direction' => 'outbound',
        'ack_control_number' => '1024',
    ]);
});

test('EDI-01 & BR-015: identical EDI payload received twice is idempotent and does not create duplicate loads', function () {
    $x12Payload = 'ST*204*2048~B2**CHROBINSON**CHR-PO-UNIQUE**PP~S5*1*LD~N1*SH*Chicago Dock~S5*2*UL~N1*CN*Dallas Dock~SE*6*2048~';

    // 1st transmission
    $res1 = $this->postJson("/api/v1/edi/inbound/{$this->partner->partner_code}", [
        'edi_content' => $x12Payload,
    ]);
    $res1->assertStatus(200);
    $firstTxId = $res1->json('transaction_id');
    $firstLoadId = $res1->json('load_id');

    $loadsCountAfterFirst = Load::where('reference_number', 'CHR-PO-UNIQUE')->count();
    expect($loadsCountAfterFirst)->toEqual(1);

    // 2nd identical transmission (network replay or retry)
    $res2 = $this->postJson("/api/v1/edi/inbound/{$this->partner->partner_code}", [
        'edi_content' => $x12Payload,
    ]);
    $res2->assertStatus(200);

    // Replay returns exact same transaction ID and does NOT duplicate load
    expect($res2->json('transaction_id'))->toEqual($firstTxId);
    expect(Load::where('reference_number', 'CHR-PO-UNIQUE')->count())->toEqual(1);
});

test('EDI-02: generates outbound EDI 214 shipment status milestone', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0401',
        'customer_id' => Customer::create(['organization_id' => $this->org->id, 'name' => 'EDI Shipper'])->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $ediService = app(EdiParserService::class);
    $outboundTx = $ediService->generate214StatusMilestone($load, $this->partner, 'X6', 'En route to destination');

    expect($outboundTx->transaction_set)->toEqual('214');
    expect($outboundTx->direction)->toEqual('outbound');
    expect($outboundTx->raw_content)->toContain('ST*214*');
    expect($outboundTx->raw_content)->toContain('AT7*X6*');
});

test('EDI-02: generates outbound EDI 210 freight details invoice', function () {
    $customer = Customer::create(['organization_id' => $this->org->id, 'name' => 'Broker Invoiced Inc']);
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0402',
        'customer_id' => $customer->id,
        'status' => Load::STATUS_INVOICED,
        'base_rate' => 2500.00,
        'total_rate' => 2500.00,
    ]);

    $invoice = Invoice::create([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'customer_id' => $customer->id,
        'invoice_number' => 'INV-202611-0402',
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addDays(30)->toDateString(),
        'subtotal' => 2500.00,
        'total_amount' => 2500.00,
        'balance_due' => 2500.00,
        'status' => Invoice::STATUS_APPROVED,
    ]);

    $ediService = app(EdiParserService::class);
    $outbound210 = $ediService->generate210Invoice($invoice, $this->partner);

    expect($outbound210->transaction_set)->toEqual('210');
    expect($outbound210->raw_content)->toContain('ST*210*');
    expect($outbound210->raw_content)->toContain('2500.00');
});

test('INT-01: can ingest ELD telematics webhook and update truck GPS position', function () {
    EldIntegration::create([
        'organization_id' => $this->org->id,
        'provider' => 'samsara',
        'api_key' => 'samsara_test_token',
        'status' => 'active',
    ]);

    $payload = [
        'vehicle_id' => 'ELD-100',
        'latitude' => 41.8820,
        'longitude' => -87.6320,
        'speed_mph' => 58.0,
        'odometer_miles' => 150240,
        'timestamp' => now()->toIso8601String(),
    ];

    $response = $this->postJson('/api/v1/webhooks/eld/samsara', $payload);

    $response->assertStatus(200);
    expect($response->json('status'))->toEqual('success');

    // Truck odometer updated from ELD
    expect($this->truck->fresh()->current_odometer)->toEqual(150240);

    // Tracking event recorded
    $this->assertDatabaseHas('tracking_events', [
        'organization_id' => $this->org->id,
        'truck_id' => $this->truck->id,
        'odometer_miles' => 150240,
        'source' => 'eld_webhook',
    ]);
});

test('outbound webhooks dispatch with valid HMAC-SHA256 signature header and audit log', function () {
    Http::fake([
        'https://external-shipper.com/webhook' => Http::response(['received' => true], 200),
    ]);

    $endpoint = WebhookEndpoint::create([
        'organization_id' => $this->org->id,
        'name' => 'External Shipper ERP',
        'url' => 'https://external-shipper.com/webhook',
        'secret_hash' => 'whsec_secret_signing_key_123',
        'events' => ['load.delivered'],
        'is_active' => true,
    ]);

    $webhookService = app(WebhookService::class);
    $deliveries = $webhookService->dispatchEvent(
        organizationId: $this->org->id,
        eventType: 'load.delivered',
        payload: ['load_number' => 'LD-9988', 'status' => 'delivered']
    );

    expect($deliveries)->toHaveCount(1);
    $delivery = $deliveries[0];

    expect($delivery->status)->toEqual('delivered');
    expect($delivery->response_status)->toEqual(200);
    expect($delivery->signature)->not->toBeNull();

    Http::assertSent(function ($request) {
        return $request->hasHeader('X-LogiMind-Signature') &&
               $request->hasHeader('X-LogiMind-Event', 'load.delivered');
    });
});
