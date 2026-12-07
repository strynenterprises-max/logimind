<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 9: Enterprise Scale and Automation Engine.
     */
    public function up(): void
    {
        Schema::create('sso_providers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('provider_name'); // Okta, Azure AD, Google Workspace, PingFederate
            $table->string('protocol', 20)->default('saml2')->index(); // saml2, oidc
            $table->string('entity_id', 255);
            $table->string('sso_url', 500);
            $table->string('slo_url', 500)->nullable();
            $table->longText('x509_certificate')->nullable();
            $table->string('metadata_url', 500)->nullable();
            $table->string('email_domain', 100)->index(); // e.g. titanfleet.com

            $table->boolean('enforce_sso')->default(false);
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'email_domain'], 'sso_org_domain_uniq');
        });

        Schema::create('automation_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('name');
            $table->text('description')->nullable();
            $table->string('trigger_event', 100)->index(); // load.status_changed, document.pod_verified, dispatch.exception_logged, invoice.created, maintenance.overdue
            $table->json('conditions')->nullable(); // array of [field, operator, value]
            $table->json('actions'); // array of [action_type, payload]

            $table->integer('execution_count')->default(0);
            $table->timestamp('last_triggered_at')->nullable();
            $table->boolean('is_active')->default(true)->index();

            $table->uuid('created_by')->nullable()->index();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'trigger_event', 'is_active'], 'auto_rule_org_trig_act_idx');
        });

        Schema::create('automation_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('automation_rule_id')->index();
            $table->foreign('automation_rule_id')->references('id')->on('automation_rules')->cascadeOnDelete();

            $table->string('trigger_event', 100)->index();
            $table->json('trigger_payload')->nullable();
            $table->string('execution_status', 30)->default('success')->index(); // success, skipped_conditions, failed
            $table->json('action_results')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('execution_time_ms')->nullable();

            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['organization_id', 'execution_status', 'created_at'], 'auto_log_org_stat_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('automation_logs');
        Schema::dropIfExists('automation_rules');
        Schema::dropIfExists('sso_providers');
    }
};
