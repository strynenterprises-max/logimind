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
        Schema::create('customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('name');
            $table->string('code', 50)->nullable()->index();
            $table->string('status', 20)->default('active')->index(); // active, inactive, hold, lead
            $table->string('billing_email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->integer('payment_terms_days')->default(30);
            $table->decimal('credit_limit', 12, 2)->default(0.00);
            $table->boolean('exempt_pod_requirement')->default(false); // BR-006 exemption

            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 10)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('country', 10)->default('USA');

            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
        });

        Schema::create('customer_contacts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('customer_id')->index();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('first_name');
            $table->string('last_name');
            $table->string('title')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('mobile', 50)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_billing')->default(false);

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('customer_id')->index();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('location_name');
            $table->string('code', 50)->nullable();
            $table->string('address_line1');
            $table->string('address_line2')->nullable();
            $table->string('city');
            $table->string('state', 10);
            $table->string('postal_code', 20);
            $table->string('country', 10)->default('USA');

            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('operating_hours')->nullable();
            $table->text('special_instructions')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'customer_id']);
        });

        Schema::create('rate_agreements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('customer_id')->index();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('lane_origin_city')->nullable();
            $table->string('lane_origin_state', 10)->nullable();
            $table->string('lane_dest_city')->nullable();
            $table->string('lane_dest_state', 10)->nullable();
            $table->string('equipment_type', 50)->default('dry_van'); // dry_van, reefer, flatbed, etc.
            $table->string('rate_type', 20)->default('flat'); // flat, per_mile
            $table->decimal('base_rate', 10, 2)->default(0.00);
            $table->json('fuel_surcharge_table')->nullable();
            $table->date('effective_date');
            $table->date('expiration_date')->nullable();
            $table->string('status', 20)->default('active')->index();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'customer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rate_agreements');
        Schema::dropIfExists('customer_locations');
        Schema::dropIfExists('customer_contacts');
        Schema::dropIfExists('customers');
    }
};
