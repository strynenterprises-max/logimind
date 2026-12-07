<?php

use App\Models\Customer;
use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Models\FinancialTransaction;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Apex Logistics Corp',
        'slug' => 'apex-logistics',
        'status' => 'active',
    ]);
    OrganizationSetting::create([
        'organization_id' => $this->org->id,
        'invoice_approval_threshold' => 5000.00,
    ]);

    $ownerRole = Role::where('slug', 'org_owner')->first();
    $cfoRole = Role::where('slug', 'cfo')->first();

    $this->billingClerk = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Bill',
        'last_name' => 'Billing',
        'name' => 'Bill Billing',
        'email' => 'bill@apexlogistics.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->billingClerk->roles()->attach($ownerRole->id);

    $this->financeManager = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Fiona',
        'last_name' => 'Finance',
        'name' => 'Fiona Finance',
        'email' => 'fiona@apexlogistics.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->financeManager->roles()->attach($cfoRole->id);

    $this->customer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Midwest Retailers Supply',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 100000.00,
        'exempt_pod_requirement' => false, // Requires verified POD per BR-006
    ]);

    $this->driver = Driver::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Sam',
        'last_name' => 'Semi',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.70,
        'cdl_number' => 'CDL-SAM-70',
        'cdl_expiration_date' => now()->addYear(),
        'medical_card_expiration_date' => now()->addYear(),
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('INV-01 & BR-006: invoice creation requires verified POD unless customer is exempt', function () {
    // Load without verified POD
    $unverifiedLoad = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0201',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_DELIVERED,
        'is_pod_verified' => false,
        'base_rate' => 2800.00,
        'total_rate' => 2800.00,
    ]);

    // Attempting to generate invoice without verified POD fails with 422
    $response = $this->actingAs($this->billingClerk)->postJson('/api/v1/invoices', [
        'load_id' => $unverifiedLoad->id,
    ]);

    $response->assertStatus(422);
    expect($response->json('errors.load_id.0'))->toContain('BR-006');

    // Customer with exemption allows invoice creation even without verified POD
    $exemptCustomer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Exempt Enterprise Freight',
        'status' => 'active',
        'exempt_pod_requirement' => true,
    ]);

    $exemptLoad = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0202',
        'customer_id' => $exemptCustomer->id,
        'status' => Load::STATUS_DELIVERED,
        'is_pod_verified' => false,
        'base_rate' => 3200.00,
        'total_rate' => 3200.00,
    ]);

    $resExempt = $this->actingAs($this->billingClerk)->postJson('/api/v1/invoices', [
        'load_id' => $exemptLoad->id,
    ]);

    $resExempt->assertStatus(201);
    expect($resExempt->json('invoice.total_amount'))->toEqual('3200.00');
});

test('INV-01 & BR-005: duplicate active invoice on same load returns 409 Conflict', function () {
    $verifiedLoad = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0203',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_DELIVERED,
        'is_pod_verified' => true,
        'base_rate' => 2500.00,
        'total_rate' => 2500.00,
    ]);

    // Create 1st invoice: SUCCESS
    $res1 = $this->actingAs($this->billingClerk)->postJson('/api/v1/invoices', [
        'load_id' => $verifiedLoad->id,
    ]);
    $res1->assertStatus(201);

    // Create 2nd active invoice for same load: BLOCKED with 409 Conflict (BR-005)
    $res2 = $this->actingAs($this->billingClerk)->postJson('/api/v1/invoices', [
        'load_id' => $verifiedLoad->id,
    ]);

    $res2->assertStatus(409);
    expect($res2->json('errors.load_id.0'))->toContain('BR-005');
});

test('INV-02: segregation of duties blocks creator from approving high-value invoice exceeding threshold', function () {
    $highValueLoad = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0204',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_DELIVERED,
        'is_pod_verified' => true,
        'base_rate' => 6500.00, // Exceeds $5,000 threshold
        'total_rate' => 6500.00,
    ]);

    $createRes = $this->actingAs($this->billingClerk)->postJson('/api/v1/invoices', [
        'load_id' => $highValueLoad->id,
    ]);
    $createRes->assertStatus(201);
    $invoiceId = $createRes->json('invoice.id');

    // 1. Creator (billingClerk) attempts to self-approve: REJECTED with 403
    $selfApproveRes = $this->actingAs($this->billingClerk)->postJson("/api/v1/invoices/{$invoiceId}/approve");
    $selfApproveRes->assertStatus(403);
    expect($selfApproveRes->json('errors.approval.0'))->toContain('Segregation of duties');

    // 2. Separate approver (financeManager) approves: APPROVED
    $managerApproveRes = $this->actingAs($this->financeManager)->postJson("/api/v1/invoices/{$invoiceId}/approve");
    $managerApproveRes->assertStatus(200);

    $invoice = Invoice::find($invoiceId);
    expect($invoice->status)->toEqual(Invoice::STATUS_APPROVED);
    expect($invoice->approved_by)->toEqual($this->financeManager->id);

    // Audit transaction logged (BR-010)
    $this->assertDatabaseHas('financial_transactions', [
        'reference_id' => $invoice->id,
        'transaction_type' => FinancialTransaction::TYPE_INVOICE_APPROVED,
    ]);
});

test('INV-02 & BR-007: approved invoices are immutable and cannot be modified', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0205',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_DELIVERED,
        'is_pod_verified' => true,
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $createRes = $this->actingAs($this->billingClerk)->postJson('/api/v1/invoices', [
        'load_id' => $load->id,
    ]);
    $invoiceId = $createRes->json('invoice.id');

    // Approve invoice
    $this->actingAs($this->financeManager)->postJson("/api/v1/invoices/{$invoiceId}/approve");

    // Attempting to modify line items on approved invoice: BLOCKED with 403 (BR-007)
    $updateRes = $this->actingAs($this->billingClerk)->putJson("/api/v1/invoices/{$invoiceId}", [
        'items' => [
            ['item_type' => 'base_freight', 'description' => 'Tampered Charge', 'quantity' => 1, 'rate' => 9999],
        ],
    ]);

    $updateRes->assertStatus(403);
    expect($updateRes->json('error'))->toContain('BR-007');
});

test('PAY-01 & PAY-02 & BR-009: payment ingestion and cash allocation enforces allocation bounds', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0206',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_DELIVERED,
        'is_pod_verified' => true,
        'base_rate' => 2400.00,
        'total_rate' => 2400.00,
    ]);

    $invRes = $this->actingAs($this->billingClerk)->postJson('/api/v1/invoices', ['load_id' => $load->id]);
    $invoiceId = $invRes->json('invoice.id');

    // Ingest $2,400 customer check payment with Idempotency-Key
    $pmtRes = $this->actingAs($this->financeManager)
        ->withHeader('Idempotency-Key', 'IDEM-PAY-001')
        ->postJson('/api/v1/payments', [
            'customer_id' => $this->customer->id,
            'amount' => 2400.00,
            'payment_method' => 'check',
            'reference_number' => 'CHK-998811',
            'payment_date' => now()->toDateString(),
        ]);

    $pmtRes->assertStatus(201);
    $paymentId = $pmtRes->json('payment.id');

    // Idempotent retry returns existing record without creating duplicate
    $pmtRetry = $this->actingAs($this->financeManager)
        ->withHeader('Idempotency-Key', 'IDEM-PAY-001')
        ->postJson('/api/v1/payments', [
            'customer_id' => $this->customer->id,
            'amount' => 2400.00,
            'payment_method' => 'check',
            'payment_date' => now()->toDateString(),
        ]);
    expect($pmtRetry->json('id'))->toEqual($paymentId);

    // Allocation attempt exceeding payment unallocated balance: REJECTED with 422 (BR-009)
    $overAllocRes = $this->actingAs($this->financeManager)->postJson("/api/v1/payments/{$paymentId}/allocate", [
        'invoice_id' => $invoiceId,
        'amount' => 3000.00, // Exceeds $2,400 unallocated balance
    ]);
    $overAllocRes->assertStatus(422);
    expect($overAllocRes->json('errors.amount.0'))->toContain('BR-009');

    // Valid allocation of full $2,400: SUCCESS
    $allocRes = $this->actingAs($this->financeManager)->postJson("/api/v1/payments/{$paymentId}/allocate", [
        'invoice_id' => $invoiceId,
        'amount' => 2400.00,
    ]);
    $allocRes->assertStatus(200);

    $invoice = Invoice::find($invoiceId);
    expect($invoice->status)->toEqual(Invoice::STATUS_PAID);
    expect($invoice->balance_due)->toEqual('0.00');

    $payment = InvoicePayment::find($paymentId);
    expect($payment->status)->toEqual(InvoicePayment::STATUS_ALLOCATED);
    expect($payment->unallocated_amount)->toEqual('0.00');

    // Full payment automatically advanced parent load state machine to Paid!
    expect($load->fresh()->status)->toEqual(Load::STATUS_PAID);
});

test('PRL-01 & BR-008: generates driver settlement and enforces single settlement per pay period', function () {
    $periodStart = now()->subDays(7)->toDateString();
    $periodEnd = now()->toDateString();

    // Create completed load for driver in this period
    Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0207',
        'customer_id' => $this->customer->id,
        'driver_id' => $this->driver->id,
        'status' => Load::STATUS_DELIVERED,
        'total_miles' => 1200.00,
        'base_rate' => 2400.00,
        'total_rate' => 2400.00,
    ]);

    // 1. Generate settlement statement: SUCCESS
    $res1 = $this->actingAs($this->financeManager)->postJson('/api/v1/payroll/settlements', [
        'driver_id' => $this->driver->id,
        'pay_period_start' => $periodStart,
        'pay_period_end' => $periodEnd,
        'deductions' => [
            ['deduction_type' => 'fuel_card', 'description' => 'Weekly Comdata Fuel Card', 'amount' => 150.00],
        ],
    ]);

    $res1->assertStatus(201);
    $data = $res1->json('settlement');

    // 1,200 miles * $0.70/mi = $840.00 gross - $150 deduction = $690.00 net
    expect($data['gross_pay'])->toEqual('840.00');
    expect($data['total_deductions'])->toEqual('150.00');
    expect($data['net_pay'])->toEqual('690.00');

    $settlementId = $data['id'];

    // 2. Attempting second settlement for same driver and period: BLOCKED with 409 (BR-008)
    $res2 = $this->actingAs($this->financeManager)->postJson('/api/v1/payroll/settlements', [
        'driver_id' => $this->driver->id,
        'pay_period_start' => $periodStart,
        'pay_period_end' => $periodEnd,
    ]);

    $res2->assertStatus(409);
    expect($res2->json('errors.driver_id.0'))->toContain('BR-008');

    // 3. Finalize settlement payment (PRL-02)
    $finalizeRes = $this->actingAs($this->financeManager)->postJson("/api/v1/payroll/settlements/{$settlementId}/finalize", [
        'payment_reference' => 'ACH-TRACE-992201',
    ]);

    $finalizeRes->assertStatus(200);

    $settlement = DriverSettlement::find($settlementId);
    expect($settlement->status)->toEqual(DriverSettlement::STATUS_PAID);
    expect($settlement->payment_reference)->toEqual('ACH-TRACE-992201');

    // Financial transaction audit (BR-010)
    $this->assertDatabaseHas('financial_transactions', [
        'reference_id' => $settlementId,
        'transaction_type' => FinancialTransaction::TYPE_SETTLEMENT_PAID,
    ]);
});
