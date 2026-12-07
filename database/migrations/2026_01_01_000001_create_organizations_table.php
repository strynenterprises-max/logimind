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
        Schema::create('organizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('dot_number')->nullable()->index();
            $table->string('mc_number')->nullable()->index();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 10)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('country', 10)->default('USA');
            $table->string('status', 20)->default('active')->index(); // active, suspended, trial
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('organization_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->unique();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
            $table->decimal('cost_per_mile', 8, 2)->default(2.10);
            $table->decimal('min_margin_percentage', 5, 2)->default(15.00);
            $table->boolean('require_pod_for_invoice')->default(true);
            $table->boolean('auto_invoice_on_pod')->default(false);
            $table->integer('default_payment_terms_days')->default(30);
            $table->decimal('invoice_approval_threshold', 12, 2)->default(5000.00);
            $table->string('timezone', 50)->default('America/New_York');
            $table->string('currency', 10)->default('USD');
            $table->json('settings_data')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organization_settings');
        Schema::dropIfExists('organizations');
    }
};
