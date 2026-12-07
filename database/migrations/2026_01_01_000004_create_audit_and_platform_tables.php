<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->nullable()->index();
            $table->uuid('actor_id')->nullable()->index();
            $table->string('action', 100)->index();
            $table->string('auditable_type', 100)->nullable()->index();
            $table->string('auditable_id', 36)->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('flags')->nullable(); // is_ai_action, is_financial_action, is_permission_change, is_security_alert, is_break_glass
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->uuid('organization_id')->index();
            $table->string('channel', 20); // email, sms, in_app
            $table->string('event_type', 50);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'channel', 'event_type']);
        });

        Schema::create('break_glass_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('super_admin_id')->index();
            $table->foreign('super_admin_id')->references('id')->on('users')->cascadeOnDelete();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('active')->index(); // active, expired, terminated
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('terminated_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->uuidMorphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('break_glass_sessions');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('audit_logs');
    }
};
