<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 6: Portals and Mobile Experience.
     */
    public function up(): void
    {
        Schema::create('portal_users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('customer_id')->nullable()->index();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->string('password');
            $table->string('portal_type', 30)->default('shipper')->index(); // shipper, broker, carrier
            $table->string('status', 20)->default('active')->index(); // active, suspended, pending

            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'email'], 'portal_usr_org_email_uniq');
            $table->index(['organization_id', 'portal_type', 'status'], 'portal_usr_org_type_stat_idx');
        });

        Schema::create('portal_access_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('portal_user_id')->index();
            $table->foreign('portal_user_id')->references('id')->on('portal_users')->cascadeOnDelete();

            $table->string('name');
            $table->string('token', 100)->unique();
            $table->json('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->index(['organization_id', 'portal_user_id'], 'portal_tok_org_usr_idx');
        });

        Schema::create('driver_mobile_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->string('device_id', 100)->nullable();
            $table->string('device_model', 100)->nullable();
            $table->string('app_version', 30)->nullable();
            $table->text('push_token')->nullable();
            $table->boolean('is_online')->default(true)->index();

            $table->decimal('last_latitude', 10, 7)->nullable();
            $table->decimal('last_longitude', 10, 7)->nullable();
            $table->timestamp('last_active_at')->useCurrent()->index();

            $table->timestamps();

            $table->index(['organization_id', 'driver_id', 'is_online'], 'drv_mob_sess_org_drv_idx');
        });

        Schema::create('driver_offline_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->uuid('stop_id')->nullable()->index();
            $table->foreign('stop_id')->references('id')->on('load_stops')->nullOnDelete();

            $table->string('event_type', 50)->index(); // stop_arrival, stop_departure, pod_uploaded, gps_ping
            $table->json('payload');
            $table->string('idempotency_key', 100)->index();

            $table->timestamp('client_timestamp')->nullable();
            $table->timestamp('synced_at')->useCurrent()->index();
            $table->timestamps();

            $table->unique(['organization_id', 'idempotency_key'], 'drv_offl_org_idem_uniq');
        });

        Schema::create('portal_activity_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('portal_user_id')->nullable()->index();
            $table->foreign('portal_user_id')->references('id')->on('portal_users')->nullOnDelete();

            $table->string('action', 50)->index(); // view_load, view_invoice, download_document, track_shipment
            $table->string('resource_type', 50)->nullable();
            $table->uuid('resource_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['organization_id', 'portal_user_id', 'created_at'], 'portal_act_org_usr_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('portal_activity_logs');
        Schema::dropIfExists('driver_offline_events');
        Schema::dropIfExists('driver_mobile_sessions');
        Schema::dropIfExists('portal_access_tokens');
        Schema::dropIfExists('portal_users');
    }
};
