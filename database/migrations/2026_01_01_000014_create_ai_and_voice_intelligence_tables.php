<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 8: AI Intelligence (Text Core & Voice).
     */
    public function up(): void
    {
        // Phase 8A: AI Sessions
        Schema::create('ai_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('session_type', 30)->default('negotiation')->index(); // negotiation, inbound_qa, copilot, ocr_audit
            $table->string('channel', 20)->default('email')->index(); // email, chat, voice, edi, internal
            $table->string('status', 20)->default('active')->index(); // active, completed, human_takeover, failed

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->uuid('customer_id')->nullable()->index();
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();

            $table->string('broker_name')->nullable();
            $table->string('broker_email')->nullable();
            $table->string('broker_phone', 50)->nullable();

            $table->uuid('user_id')->nullable()->index(); // Context requesting user (BR-012)
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->json('context_data')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'session_type', 'status'], 'ai_sess_org_type_stat_idx');
        });

        // Negotiation Turns (Model I Outbound Negotiator)
        Schema::create('negotiation_turns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('ai_session_id')->index();
            $table->foreign('ai_session_id')->references('id')->on('ai_sessions')->cascadeOnDelete();

            $table->integer('turn_number')->default(1);
            $table->string('speaker', 20); // broker, ai_agent, human_dispatcher
            $table->text('message_text');

            $table->decimal('proposed_rate', 10, 2)->nullable();
            $table->decimal('counter_rate', 10, 2)->nullable();
            $table->decimal('floor_rate_calculated', 10, 2)->nullable();

            $table->boolean('is_floor_overridden')->default(false)->index();
            $table->boolean('is_equipment_confirmed')->default(false);
            $table->string('sentiment', 20)->nullable(); // positive, neutral, aggressive, declining

            $table->json('extracted_terms')->nullable(); // origin, dest, miles, weight, eq
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ai_session_id', 'turn_number'], 'neg_turn_sess_num_idx');
        });

        // Guardrail Events (BR-016 Floor Rate, BR-017 Equipment Lock)
        Schema::create('guardrail_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('ai_session_id')->nullable()->index();
            $table->foreign('ai_session_id')->references('id')->on('ai_sessions')->nullOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->string('rule_code', 20)->index(); // BR-016, BR-017, BR-013
            $table->string('action_taken', 50)->index(); // RATE_OVERRIDDEN, COMMITMENT_BLOCKED, APPROVAL_REQUIRED

            $table->decimal('proposed_value', 10, 2)->nullable();
            $table->decimal('enforced_value', 10, 2)->nullable();
            $table->text('rationale');
            $table->json('metadata')->nullable();

            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['organization_id', 'rule_code', 'created_at'], 'grd_org_rule_time_idx');
        });

        // Fallback Events (BR-018 Grounded TMS Answer, BR-019 Zero Speculation)
        Schema::create('fallback_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->nullable()->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->nullOnDelete();

            $table->uuid('ai_session_id')->nullable()->index();
            $table->foreign('ai_session_id')->references('id')->on('ai_sessions')->nullOnDelete();

            $table->string('query_category', 50)->default('eta_status')->index(); // eta_status, driver_location, rate_inquiry, invoice_status
            $table->text('prompt_text');
            $table->string('trigger_reason', 100); // MISSING_VERIFIED_TMS_RECORD, GPS_OFFLINE, UNVERIFIED_LOAD
            $table->text('enforced_fallback_response');

            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Load Scoring Rules (Deterministic Deadhead Minimizer)
        Schema::create('load_scoring_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('rule_name');
            $table->decimal('deadhead_weight', 5, 2)->default(0.40);
            $table->decimal('rpm_weight', 5, 2)->default(0.35);
            $table->decimal('equipment_weight', 5, 2)->default(0.15);
            $table->decimal('driver_pref_weight', 5, 2)->default(0.10);
            $table->integer('max_deadhead_miles')->default(150);
            $table->decimal('min_rate_per_mile', 6, 2)->default(2.20);
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
        });

        // OCR Extractions & Accounting Parser (BR-020)
        Schema::create('ocr_extractions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('document_id')->index();
            $table->foreign('document_id')->references('id')->on('documents')->cascadeOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->string('document_type', 50); // rate_confirmation, bill_of_lading, proof_of_delivery
            $table->decimal('confidence_score', 5, 2)->index(); // 0.00 to 1.00
            $table->boolean('requires_human_review')->default(false)->index(); // true if confidence < 0.85

            $table->json('extracted_fields'); // rate, fuel, origin, dest, weight, reference_no, signature_detected
            $table->string('review_status', 30)->default('pending')->index(); // pending, approved, edited, rejected
            $table->uuid('reviewed_by')->nullable()->index();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index(['organization_id', 'requires_human_review', 'review_status'], 'ocr_org_rev_stat_idx');
        });

        // AI Recommendations & Human Approvals (BR-013)
        Schema::create('ai_recommendations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('agent_type', 30)->index(); // negotiator, inbound_qa, dispatch_scorer, revenue, ocr_accounting
            $table->string('action_type', 50)->index(); // accept_rate, book_load, dispatch_driver, approve_invoice, void_invoice
            $table->string('risk_level', 20)->default('medium')->index(); // low, medium, high_financial

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->uuid('ai_session_id')->nullable()->index();
            $table->foreign('ai_session_id')->references('id')->on('ai_sessions')->nullOnDelete();

            $table->text('summary');
            $table->json('proposed_payload');
            $table->decimal('confidence', 5, 2)->default(0.90);

            $table->string('status', 30)->default('pending')->index(); // pending, approved, rejected, auto_executed
            $table->boolean('requires_approval')->default(true)->index(); // BR-013

            $table->uuid('acted_by')->nullable()->index();
            $table->foreign('acted_by')->references('id')->on('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('acted_at')->nullable();

            $table->timestamps();

            $table->index(['organization_id', 'status', 'requires_approval'], 'ai_rec_org_stat_appr_idx');
        });

        // Phase 8B: Voice Calls & Streaming Telephony
        Schema::create('voice_calls', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('call_sid', 100)->unique();
            $table->string('direction', 20)->default('inbound')->index(); // inbound, outbound
            $table->string('from_number', 50)->index();
            $table->string('to_number', 50);
            $table->string('caller_type', 30)->default('unknown')->index(); // broker, driver, shipper, unknown

            $table->uuid('driver_id')->nullable()->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->nullOnDelete();

            $table->uuid('customer_id')->nullable()->index();
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->string('status', 30)->default('initiated')->index(); // initiated, ringing, in_progress, completed, busy, failed, dropped
            $table->integer('duration_seconds')->default(0);
            $table->decimal('avg_latency_ms', 8, 2)->nullable(); // Production target: < 2000 ms

            $table->boolean('sms_fallback_sent')->default(false)->index();
            $table->text('sms_fallback_text')->nullable();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status'], 'vc_org_status_idx');
        });

        // Voice Transcripts (Whisper STT & Streaming TTS)
        Schema::create('voice_transcripts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('voice_call_id')->index();
            $table->foreign('voice_call_id')->references('id')->on('voice_calls')->cascadeOnDelete();

            $table->integer('sequence')->default(1);
            $table->string('speaker', 20); // caller, ai_agent
            $table->text('text');

            $table->decimal('stt_confidence', 5, 2)->nullable();
            $table->integer('latency_turnaround_ms')->nullable(); // Caller speech end -> Agent voice start

            $table->string('intent_detected', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['voice_call_id', 'sequence'], 'vt_call_seq_idx');
        });

        // Voice Events & Dropout Recovery
        Schema::create('voice_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('voice_call_id')->index();
            $table->foreign('voice_call_id')->references('id')->on('voice_calls')->cascadeOnDelete();

            $table->string('event_type', 50); // call_answered, speech_detected, dropout_detected, reconnect_attempted, sms_fallback_dispatched
            $table->json('event_payload')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voice_events');
        Schema::dropIfExists('voice_transcripts');
        Schema::dropIfExists('voice_calls');
        Schema::dropIfExists('ai_recommendations');
        Schema::dropIfExists('ocr_extractions');
        Schema::dropIfExists('load_scoring_rules');
        Schema::dropIfExists('fallback_events');
        Schema::dropIfExists('guardrail_events');
        Schema::dropIfExists('negotiation_turns');
        Schema::dropIfExists('ai_sessions');
    }
};
