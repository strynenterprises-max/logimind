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
        Schema::create('loads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('load_number', 50)->index();
            $table->uuid('customer_id')->index();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('reference_number', 100)->nullable()->index(); // Shipper/Broker reference
            $table->string('status', 30)->default('draft')->index();
            $table->string('previous_status', 30)->nullable();
            $table->string('equipment_type', 50)->default('dry_van');

            $table->decimal('total_miles', 8, 2)->default(0.00);
            $table->decimal('empty_miles', 8, 2)->default(0.00);

            $table->decimal('base_rate', 10, 2)->default(0.00);
            $table->decimal('fuel_surcharge', 10, 2)->default(0.00);
            $table->decimal('accessorial_rate', 10, 2)->default(0.00);
            $table->decimal('total_rate', 10, 2)->default(0.00);
            $table->string('currency', 3)->default('USD');

            $table->uuid('driver_id')->nullable()->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->nullOnDelete();

            $table->uuid('truck_id')->nullable()->index();
            $table->foreign('truck_id')->references('id')->on('trucks')->nullOnDelete();

            $table->uuid('trailer_id')->nullable()->index();
            $table->foreign('trailer_id')->references('id')->on('trailers')->nullOnDelete();

            $table->uuid('dispatcher_id')->nullable()->index();
            $table->foreign('dispatcher_id')->references('id')->on('users')->nullOnDelete();

            $table->boolean('is_pod_verified')->default(false)->index();
            $table->text('special_instructions')->nullable();
            $table->text('internal_notes')->nullable();

            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'load_number']);
            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'customer_id', 'status'], 'loads_org_cust_status_idx');
        });

        Schema::create('load_stops', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->integer('stop_sequence')->default(1);
            $table->string('stop_type', 20)->default('pickup')->index(); // pickup, delivery, waypoint
            $table->string('facility_name');
            $table->string('address_line1');
            $table->string('address_line2')->nullable();
            $table->string('city');
            $table->string('state', 10);
            $table->string('postal_code', 20);
            $table->string('country', 10)->default('USA');

            $table->boolean('appointment_required')->default(false);
            $table->dateTime('appointment_window_start')->nullable();
            $table->dateTime('appointment_window_end')->nullable();
            $table->dateTime('estimated_arrival_at')->nullable();
            $table->dateTime('actual_arrival_at')->nullable();
            $table->dateTime('actual_departure_at')->nullable();

            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->string('reference_numbers')->nullable();
            $table->text('special_instructions')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, en_route, arrived, completed, skipped

            $table->timestamps();
            $table->softDeletes();

            $table->index(['load_id', 'stop_sequence']);
            $table->index(['organization_id', 'load_id']);
        });

        Schema::create('load_commodities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->uuid('stop_id')->nullable()->index();
            $table->foreign('stop_id')->references('id')->on('load_stops')->nullOnDelete();

            $table->string('description');
            $table->decimal('weight_lbs', 10, 2)->nullable();
            $table->integer('piece_count')->nullable();
            $table->string('packaging_type', 30)->default('pallets');
            $table->boolean('is_hazardous')->default(false);
            $table->string('hazmat_class', 20)->nullable();
            $table->decimal('temperature_required', 5, 2)->nullable();
            $table->string('temperature_unit', 5)->default('F');
            $table->decimal('declared_value', 12, 2)->nullable();

            $table->timestamps();
        });

        Schema::create('load_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->uuid('actor_id')->nullable()->index();
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();

            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->index();
            $table->string('reason')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('metadata')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['load_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('load_status_history');
        Schema::dropIfExists('load_commodities');
        Schema::dropIfExists('load_stops');
        Schema::dropIfExists('loads');
    }
};
