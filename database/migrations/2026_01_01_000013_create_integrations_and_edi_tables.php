<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 7: Integrations and EDI Gateway.
     */
    public function up(): void
    {
        Schema::create('edi_partners', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('partner_name');
            $table->string('partner_code', 50)->index(); // e.g. CH_ROBINSON, JB_HUNT, TQL
            $table->string('isa_sender_id', 30)->nullable();
            $table->string('isa_receiver_id', 30)->nullable();
            $table->string('gs_sender_id', 30)->nullable();
            $table->string('gs_receiver_id', 30)->nullable();
            $table->string('element_delimiter', 5)->default('*');
            $table->string('sub_element_delimiter', 5)->default(':');
            $table->string('segment_terminator', 5)->default('~');

            $table->string('auth_secret', 255)->nullable();
            $table->boolean('auto_ack_997')->default(true);
            $table->boolean('auto_accept_204')->default(false);
            $table->string('status', 20)->default('active')->index(); // active, testing, inactive

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'partner_code'], 'edi_part_org_code_uniq');
        });

        Schema::create('edi_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('edi_partner_id')->index();
            $table->foreign('edi_partner_id')->references('id')->on('edi_partners')->cascadeOnDelete();

            $table->string('transaction_set', 10)->index(); // 204, 210, 214, 990, 997
            $table->string('direction', 20)->default('inbound')->index(); // inbound, outbound
            $table->json('mapping_config')->nullable();
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();

            $table->unique(['edi_partner_id', 'transaction_set', 'direction'], 'edi_prof_part_tx_dir_uniq');
        });

        Schema::create('edi_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('edi_partner_id')->index();
            $table->foreign('edi_partner_id')->references('id')->on('edi_partners')->cascadeOnDelete();

            $table->string('control_number', 50)->index();
            $table->string('transaction_set', 10)->index(); // 204, 210, 214, 990, 997
            $table->string('direction', 20)->default('inbound')->index(); // inbound, outbound
            $table->string('status', 30)->default('received')->index(); // received, processed, acknowledged, error

            $table->longText('raw_content');
            $table->json('parsed_data')->nullable();
            $table->text('error_message')->nullable();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->uuid('invoice_id')->nullable()->index();
            $table->foreign('invoice_id')->references('id')->on('invoices')->nullOnDelete();

            $table->string('ack_control_number', 50)->nullable();
            $table->string('idempotency_hash', 64)->index(); // BR-015 deduplication SHA-256

            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'idempotency_hash'], 'edi_tx_org_hash_uniq');
            $table->index(['organization_id', 'transaction_set', 'status'], 'edi_tx_org_set_stat_idx');
        });

        Schema::create('edi_segments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('edi_transaction_id')->index();
            $table->foreign('edi_transaction_id')->references('id')->on('edi_transactions')->cascadeOnDelete();

            $table->string('segment_tag', 10)->index(); // ISA, GS, ST, B2, N1, S5, G62, OID, SE, GE, IEA
            $table->integer('segment_index')->default(0);
            $table->json('elements');

            $table->timestamps();

            $table->index(['edi_transaction_id', 'segment_index'], 'edi_seg_tx_idx');
        });

        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('name');
            $table->string('url', 500);
            $table->string('secret_hash', 255); // Secret for HMAC-SHA256 signing
            $table->json('events'); // array of subscribed events
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active'], 'wh_ep_org_active_idx');
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('webhook_endpoint_id')->index();
            $table->foreign('webhook_endpoint_id')->references('id')->on('webhook_endpoints')->cascadeOnDelete();

            $table->string('event_type', 100)->index();
            $table->string('event_id', 100)->index(); // BR-015 event deduplication key
            $table->json('payload');
            $table->string('signature', 128)->nullable();

            $table->integer('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending, delivered, failed
            $table->integer('attempts')->default(0);

            $table->dateTime('next_retry_at')->nullable()->index();
            $table->dateTime('delivered_at')->nullable();

            $table->timestamps();

            $table->unique(['organization_id', 'webhook_endpoint_id', 'event_id'], 'wh_del_org_ep_evt_uniq');
            $table->index(['organization_id', 'status'], 'wh_del_org_stat_idx');
        });

        Schema::create('eld_integrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('provider', 50)->index(); // samsara, motive, geotab, keep_truckin
            $table->text('api_key'); // Encrypted
            $table->string('webhook_secret', 255)->nullable();
            $table->string('status', 20)->default('active')->index(); // active, inactive, error
            $table->timestamp('last_synced_at')->nullable();
            $table->json('settings')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'provider'], 'eld_org_provider_uniq');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eld_integrations');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
        Schema::dropIfExists('edi_segments');
        Schema::dropIfExists('edi_transactions');
        Schema::dropIfExists('edi_profiles');
        Schema::dropIfExists('edi_partners');
    }
};
