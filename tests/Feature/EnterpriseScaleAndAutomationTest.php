<?php

use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\SsoProvider;
use App\Models\User;
use App\Services\EnterpriseAutomationEngine;
use App\Services\ExecutiveReportService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Enterprise Logistics Global',
        'slug' => 'enterprise-logistics',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->org->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->adminUser = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Emma',
        'last_name' => 'Enterprise',
        'name' => 'Emma Enterprise',
        'email' => 'emma@enterpriselogistics.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->adminUser->roles()->attach($ownerRole->id);

    $this->customer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'Global Retail Supplies',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 200000.00,
        'exempt_pod_requirement' => true,
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('AUT-01: can create automation rule and execute autonomous invoice generation upon condition match', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0601',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_DELIVERED,
        'is_pod_verified' => true,
        'base_rate' => 3500.00,
        'total_rate' => 3500.00,
    ]);

    // Create automation rule: When document.pod_verified And status = delivered Then auto_generate_invoice
    $rule = AutomationRule::create([
        'organization_id' => $this->org->id,
        'name' => 'Auto-Invoice on Delivery',
        'trigger_event' => 'document.pod_verified',
        'conditions' => [
            ['field' => 'status', 'operator' => '=', 'value' => 'delivered'],
        ],
        'actions' => [
            ['action_type' => 'auto_generate_invoice', 'payload' => ['load_id' => $load->id]],
        ],
        'is_active' => true,
    ]);

    $engine = app(EnterpriseAutomationEngine::class);

    // Evaluate trigger with matching status payload
    $result = $engine->evaluateAndExecute(
        organizationId: $this->org->id,
        triggerEvent: 'document.pod_verified',
        payload: ['load_id' => $load->id, 'status' => 'delivered']
    );

    expect($result['rules_evaluated'])->toEqual(1);
    expect($result['results'][0]['status'])->toEqual('executed');

    // Confirm rule execution count incremented
    expect($rule->fresh()->execution_count)->toEqual(1);

    // Confirm invoice was autonomously created
    $this->assertDatabaseHas('invoices', [
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'total_amount' => '3500.00',
    ]);

    // Confirm automation execution log recorded
    $this->assertDatabaseHas('automation_logs', [
        'organization_id' => $this->org->id,
        'automation_rule_id' => $rule->id,
        'execution_status' => AutomationLog::STATUS_SUCCESS,
    ]);
});

test('AUT-01: automation rule skips execution when conditions do not match', function () {
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0602',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_IN_TRANSIT, // Not delivered
        'base_rate' => 2000.00,
        'total_rate' => 2000.00,
    ]);

    $rule = AutomationRule::create([
        'organization_id' => $this->org->id,
        'name' => 'Deliver Only Invoicing Rule',
        'trigger_event' => 'load.status_changed',
        'conditions' => [
            ['field' => 'status', 'operator' => '=', 'value' => 'delivered'],
        ],
        'actions' => [
            ['action_type' => 'auto_generate_invoice', 'payload' => ['load_id' => $load->id]],
        ],
        'is_active' => true,
    ]);

    $engine = app(EnterpriseAutomationEngine::class);

    // Trigger with in_transit status
    $result = $engine->evaluateAndExecute(
        organizationId: $this->org->id,
        triggerEvent: 'load.status_changed',
        payload: ['load_id' => $load->id, 'status' => 'in_transit']
    );

    expect($result['results'][0]['status'])->toEqual('skipped');

    // Confirm no invoice created
    expect(Invoice::where('load_id', $load->id)->count())->toEqual(0);

    // Log shows skipped status
    $this->assertDatabaseHas('automation_logs', [
        'automation_rule_id' => $rule->id,
        'execution_status' => AutomationLog::STATUS_SKIPPED,
    ]);
});

test('RPT-01 & SCR-170: ExecutiveReportService generates accurate KPIs, deadhead % and under-24h billing velocity', function () {
    // 1. Create invoiced load
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0603',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_INVOICED,
        'total_miles' => 900.00,
        'empty_miles' => 100.00, // 10% deadhead ratio
        'base_rate' => 3000.00,
        'total_rate' => 3000.00,
    ]);

    Invoice::create([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 'INV-202611-0603',
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addDays(30)->toDateString(),
        'subtotal' => 3000.00,
        'total_amount' => 3000.00,
        'balance_due' => 3000.00,
        'status' => Invoice::STATUS_APPROVED,
    ]);

    $reportService = app(ExecutiveReportService::class);
    $report = $reportService->generateExecutiveReport($this->org->id);

    expect($report['financial']['total_billed_revenue'])->toEqual(3000.00);
    expect($report['financial']['open_ar_balance'])->toEqual(3000.00);

    // Deadhead check: 100 empty / (900 + 100) = 10.0%
    expect($report['fleet_efficiency']['deadhead_percentage'])->toEqual(10.0);
    expect($report['fleet_efficiency']['deadhead_reduction_target_met'])->toBeTrue();

    // Billing velocity check
    expect($report['billing_velocity']['fast_billing_pct'])->toBeGreaterThanOrEqual(80.0);
    expect($report['billing_velocity']['target_24h_met'])->toBeTrue();
});

test('Enterprise SSO: can configure SAML 2.0 provider and authenticate via ACS', function () {
    // 1. Configure Okta SSO provider
    $provider = SsoProvider::create([
        'organization_id' => $this->org->id,
        'provider_name' => 'Okta Enterprise',
        'protocol' => 'saml2',
        'entity_id' => 'http://www.okta.com/exk1234567',
        'sso_url' => 'https://enterprise.okta.com/app/sso',
        'email_domain' => 'enterpriselogistics.com',
        'enforce_sso' => true,
        'is_active' => true,
    ]);

    // 2. Export SP metadata XML
    $metaRes = $this->get("/sso/{$provider->id}/metadata");
    $metaRes->assertStatus(200);
    $metaRes->assertHeader('Content-Type', 'application/xml');
    expect($metaRes->getContent())->toContain('md:EntityDescriptor');

    // 3. Authenticate via SAML 2.0 ACS endpoint
    $acsRes = $this->postJson("/sso/{$provider->id}/acs", [
        'NameID' => 'john.doe@enterpriselogistics.com',
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);

    $acsRes->assertStatus(200);
    expect($acsRes->json('user.email'))->toEqual('john.doe@enterpriselogistics.com');

    // Confirm user auto-provisioned in tenant
    $this->assertDatabaseHas('users', [
        'organization_id' => $this->org->id,
        'email' => 'john.doe@enterpriselogistics.com',
    ]);
});
