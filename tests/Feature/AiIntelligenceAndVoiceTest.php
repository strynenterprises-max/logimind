<?php

use App\Models\AiRecommendation;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Driver;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\OcrExtraction;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\TrackingEvent;
use App\Models\Trailer;
use App\Models\Truck;
use App\Models\User;
use App\Models\VoiceCall;
use App\Services\AI\Guardrails\GroundedAnswerGuardrail;
use App\Services\AI\InboundQueryService;
use App\Services\AI\LoadScoringService;
use App\Services\AI\OcrAccountingAuditService;
use App\Services\AI\OutboundNegotiationService;
use App\Services\AI\VoiceTelephonyService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'CyberFreight AI Carrier',
        'slug' => 'cyberfreight-ai',
        'status' => 'active',
    ]);
    OrganizationSetting::create([
        'organization_id' => $this->org->id,
        'cost_per_mile' => 2.10,
        'min_margin_percentage' => 15.00,
    ]);

    $ownerRole = Role::where('slug', 'org_owner')->first();
    $driverRole = Role::where('slug', 'driver')->first();

    $this->dispatcher = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Alice',
        'last_name' => 'AI',
        'name' => 'Alice AI',
        'email' => 'alice@cyberfreight.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->dispatcher->roles()->attach($ownerRole->id);

    // Driver user without financial/invoice permissions (for BR-012 test)
    $this->driverUser = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Dave',
        'last_name' => 'Driver',
        'name' => 'Dave Driver',
        'email' => 'dave@cyberfreight.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->driverUser->roles()->attach($driverRole->id);

    $this->customer = Customer::create([
        'organization_id' => $this->org->id,
        'name' => 'National Retail Logistics',
        'phone' => '+13125550188',
        'status' => 'active',
    ]);

    $this->driver = Driver::create([
        'organization_id' => $this->org->id,
        'user_id' => $this->driverUser->id,
        'first_name' => 'Dave',
        'last_name' => 'Driver',
        'phone' => '+13125550177',
        'status' => 'active',
        'driver_type' => 'company_driver',
        'pay_type' => 'per_mile',
        'pay_rate' => 0.65,
    ]);

    $this->truck = Truck::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'AI-101',
        'vin' => '1FUJGLDR5EL777777',
        'status' => 'available',
        'current_odometer' => 180000,
        'fuel_type' => 'diesel',
    ]);

    $this->trailer = Trailer::create([
        'organization_id' => $this->org->id,
        'unit_number' => 'TLR-5310',
        'trailer_type' => 'dry_van',
        'length_feet' => 53,
        'status' => 'available',
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('BR-016: Floor Rate Guardrail overrides sub-margin offer and logs guardrail event', function () {
    // 700 miles @ $2.10/mi = $1,470 cost * 1.15 min margin = $1,690.50 operating floor
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0501',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_QUOTED,
        'total_miles' => 700.00,
        'equipment_type' => 'dry_van',
        'base_rate' => 1800.00,
        'total_rate' => 1800.00,
    ]);

    $negotiationService = app(OutboundNegotiationService::class);
    $session = $negotiationService->startSession([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'broker_name' => 'TQL Brokerage Desk',
    ], $this->dispatcher);

    // Broker bids $1,300 (which is below the $1,690.50 floor!)
    $turnResult = $negotiationService->processTurn($session, 'Can you cover for $1,300 flat all in?', 1300.00, $this->dispatcher);

    expect($turnResult['is_floor_overridden'])->toBeTrue();
    expect((float) $turnResult['counter_rate'])->toBeGreaterThanOrEqual(1690.50);

    // Confirm guardrail event logged
    $this->assertDatabaseHas('guardrail_events', [
        'organization_id' => $this->org->id,
        'ai_session_id' => $session->id,
        'rule_code' => 'BR-016',
        'action_taken' => 'RATE_OVERRIDDEN',
        'proposed_value' => '1300.00',
        'enforced_value' => '1690.50',
    ]);
});

test('BR-017: Equipment Lock Guardrail blocks rate commitment when equipment is not available', function () {
    // Mark all trucks out of service
    Truck::where('organization_id', $this->org->id)->update(['status' => 'out_of_service']);

    $negotiationService = app(OutboundNegotiationService::class);
    $session = $negotiationService->startSession([
        'organization_id' => $this->org->id,
        'broker_name' => 'Echo Global Logistics',
    ], $this->dispatcher);

    $turnResult = $negotiationService->processTurn($session, 'Will pay $2,800 for reefer load today.', 2800.00, $this->dispatcher);

    expect($turnResult['is_equipment_confirmed'])->toBeFalse();
    expect($turnResult['message'])->toContain('confirming equipment availability');

    $this->assertDatabaseHas('guardrail_events', [
        'organization_id' => $this->org->id,
        'ai_session_id' => $session->id,
        'rule_code' => 'BR-017',
        'action_taken' => 'COMMITMENT_BLOCKED',
    ]);
});

test('BR-018 & BR-019: Model II returns exact fallback string when verified record or GPS is missing', function () {
    $inboundService = app(InboundQueryService::class);

    // 1. Non-existent load query
    $missingResult = $inboundService->answerQuery('Where is load LD-999999-9999 right now?', $this->org->id, $this->dispatcher);
    expect($missingResult['is_grounded'])->toBeFalse();
    expect($missingResult['answer'])->toEqual('I do not have access to that information in our system at this moment.');

    // Confirm fallback event logged
    $this->assertDatabaseHas('fallback_events', [
        'organization_id' => $this->org->id,
        'enforced_fallback_response' => GroundedAnswerGuardrail::FALLBACK_STRING,
    ]);

    // 2. Existing load but GPS has been offline for 12 hours (stale telematics)
    $load = Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0502',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_IN_TRANSIT,
        'base_rate' => 2100.00,
        'total_rate' => 2100.00,
    ]);

    TrackingEvent::create([
        'organization_id' => $this->org->id,
        'load_id' => $load->id,
        'latitude' => 41.88,
        'longitude' => -87.63,
        'speed_mph' => 0,
        'recorded_at' => now()->subHours(12), // 12 hours stale
    ]);

    $staleResult = $inboundService->answerQuery("What is the exact ETA for load {$load->load_number}?", $this->org->id, $this->dispatcher);
    expect($staleResult['is_grounded'])->toBeFalse();
    expect($staleResult['answer'])->toEqual(GroundedAnswerGuardrail::FALLBACK_STRING);

    // 3. Delivered load (verified status) returns grounded fact
    $load->update(['status' => Load::STATUS_DELIVERED]);
    $groundedResult = $inboundService->answerQuery("What is the status of load {$load->load_number}?", $this->org->id, $this->dispatcher);
    expect($groundedResult['is_grounded'])->toBeTrue();
    expect($groundedResult['answer'])->toContain("Load {$load->load_number} has been delivered");
});

test('AGT-04: LoadScoringService ranks candidate loads to minimize deadhead distance', function () {
    // High deadhead load (120 miles empty)
    Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0503',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_PLANNED,
        'total_miles' => 600.00,
        'empty_miles' => 120.00,
        'base_rate' => 1500.00,
        'total_rate' => 1500.00,
    ]);

    // Low deadhead load (10 miles empty, high rate $2,400)
    Load::create([
        'organization_id' => $this->org->id,
        'load_number' => 'LD-202611-0504',
        'customer_id' => $this->customer->id,
        'status' => Load::STATUS_PLANNED,
        'total_miles' => 600.00,
        'empty_miles' => 10.00,
        'base_rate' => 2400.00,
        'total_rate' => 2400.00,
    ]);

    $scoringService = app(LoadScoringService::class);
    $ranked = $scoringService->scoreCandidateLoads($this->driver, $this->org->id);

    expect(count($ranked))->toBeGreaterThanOrEqual(2);
    // Low deadhead load ranks #1 with highest score
    expect($ranked[0]['load_number'])->toEqual('LD-202611-0504');
    expect($ranked[0]['composite_score'])->toBeGreaterThan($ranked[1]['composite_score']);
});

test('BR-020: low-confidence OCR extraction (< 0.85) routes to human review queue', function () {
    $document = Document::create([
        'organization_id' => $this->org->id,
        'documentable_type' => Load::class,
        'documentable_id' => (string) Str::uuid(),
        'category' => 'rate_confirmation',
        'file_name' => 'blurry_unclear_fax_ratecon.pdf', // Triggers sub-0.85 confidence
        'file_path' => 'tenants/test.pdf',
        'mime_type' => 'application/pdf',
        'status' => Document::STATUS_UPLOADED,
    ]);

    $ocrService = app(OcrAccountingAuditService::class);
    $extraction = $ocrService->auditDocument($document);

    expect((float) $extraction->confidence_score)->toBeLessThan(0.85);
    expect($extraction->requires_human_review)->toBeTrue();
    expect($extraction->review_status)->toEqual(OcrExtraction::STATUS_PENDING);
    expect($document->fresh()->status)->toEqual(Document::STATUS_NEEDS_REVIEW);
});

test('BR-012: AI Copilot refuses financial query for user without invoices.view permission', function () {
    Invoice::create([
        'organization_id' => $this->org->id,
        'load_id' => (string) Str::uuid(),
        'customer_id' => $this->customer->id,
        'invoice_number' => 'INV-202611-0501',
        'issue_date' => now()->toDateString(),
        'due_date' => now()->addDays(30)->toDateString(),
        'total_amount' => 75000.00,
        'balance_due' => 75000.00,
        'status' => Invoice::STATUS_APPROVED,
    ]);

    // 1. Driver without invoices.invoice.view queries copilot for financial totals -> REFUSED
    $driverResponse = $this->actingAs($this->driverUser)->postJson('/api/v1/ai/copilot/chat', [
        'query' => 'What is our total billed revenue this month?',
    ]);

    $driverResponse->assertStatus(200);
    expect($driverResponse->json('authorized'))->toBeFalse();
    expect($driverResponse->json('answer'))->toContain('Access Denied');
    expect($driverResponse->json('answer'))->not->toContain('75,000');

    // 2. Dispatcher with permissions queries copilot -> AUTHORIZED
    $adminResponse = $this->actingAs($this->dispatcher)->postJson('/api/v1/ai/copilot/chat', [
        'query' => 'What is our total billed revenue this month?',
    ]);

    $adminResponse->assertStatus(200);
    expect($adminResponse->json('authorized'))->toBeTrue();
    expect($adminResponse->json('answer'))->toContain('75,000');
});

test('BR-013: high-risk AI recommendation requires human approval action', function () {
    $recommendation = AiRecommendation::create([
        'organization_id' => $this->org->id,
        'agent_type' => AiRecommendation::AGENT_NEGOTIATOR,
        'action_type' => 'accept_rate',
        'risk_level' => AiRecommendation::RISK_HIGH_FINANCIAL,
        'summary' => 'Model I recommends accepting broker offer of $2,400',
        'proposed_payload' => ['rate' => 2400.00],
        'status' => AiRecommendation::STATUS_PENDING,
        'requires_approval' => true,
    ]);

    // Human supervisor approves recommendation (AI-02)
    $response = $this->actingAs($this->dispatcher)->postJson("/api/v1/ai/approvals/{$recommendation->id}/action", [
        'action' => 'approve',
        'review_notes' => 'Rate confirmed with dispatcher',
    ]);

    $response->assertStatus(200);
    expect($recommendation->fresh()->status)->toEqual(AiRecommendation::STATUS_APPROVED);
    expect($recommendation->fresh()->acted_by)->toEqual($this->dispatcher->id);
});

test('Phase 8B: Twilio Voice call triage, sub-2.0s turnaround latency, and dropout SMS fallback', function () {
    $voiceService = app(VoiceTelephonyService::class);

    // 1. Inbound call triage from driver phone number
    $callData = $voiceService->handleIncomingCall([
        'From' => '+13125550177', // Driver Dennis phone
        'To' => '+18005550199',
        'CallSid' => 'CA_TEST_1001',
    ], $this->org->id);

    expect($callData['caller_type'])->toEqual('driver');
    expect($callData['twiml_say'])->toContain('Hello Dave');

    $call = VoiceCall::find($callData['call_id']);

    // 2. Conversational turn with latency measurement (< 2.0s target)
    $turnResult = $voiceService->processVoiceTurn($call, 'What is the status of my load?');
    expect($turnResult['turnaround_latency_ms'])->toBeLessThan(2000); // Production target: < 2.0s
    expect($call->fresh()->avg_latency_ms)->toBeLessThan(2000);

    // 3. Call disconnect triggers automatic SMS fallback
    $droppedCall = $voiceService->handleCallStatus($call, 'dropped');
    expect($droppedCall->sms_fallback_sent)->toBeTrue();
    expect($droppedCall->sms_fallback_text)->toContain('LogiMind Voice Update: We noticed our call disconnected.');

    $this->assertDatabaseHas('voice_events', [
        'voice_call_id' => $call->id,
        'event_type' => 'sms_fallback_dispatched',
    ]);
});
