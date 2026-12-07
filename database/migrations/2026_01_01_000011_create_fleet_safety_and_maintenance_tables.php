<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 5: Fleet, Safety and Maintenance.
     */
    public function up(): void
    {
        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('truck_id')->nullable()->index();
            $table->foreign('truck_id')->references('id')->on('trucks')->cascadeOnDelete();

            $table->uuid('trailer_id')->nullable()->index();
            $table->foreign('trailer_id')->references('id')->on('trailers')->cascadeOnDelete();

            $table->string('service_name');
            $table->integer('interval_miles')->nullable();
            $table->integer('interval_days')->nullable();

            $table->date('last_service_date')->nullable();
            $table->integer('last_service_odometer')->nullable();

            $table->date('next_service_date')->nullable()->index();
            $table->integer('next_service_odometer')->nullable()->index();

            $table->boolean('is_overdue')->default(false)->index();
            $table->string('status', 20)->default('active')->index(); // active, paused, retired

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_overdue'], 'maint_org_overdue_idx');
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('work_order_number', 50);

            $table->uuid('truck_id')->nullable()->index();
            $table->foreign('truck_id')->references('id')->on('trucks')->nullOnDelete();

            $table->uuid('trailer_id')->nullable()->index();
            $table->foreign('trailer_id')->references('id')->on('trailers')->nullOnDelete();

            $table->string('status', 30)->default('open')->index(); // open, in_progress, waiting_for_parts, completed, cancelled
            $table->string('priority', 20)->default('medium')->index(); // low, medium, high, critical
            $table->string('maintenance_type', 30)->default('preventative'); // preventative, repair, breakdown, inspection, tire

            $table->text('description');
            $table->string('vendor_or_shop_name')->nullable();
            $table->integer('odometer_at_service')->nullable();

            $table->decimal('total_labor_cost', 12, 2)->default(0.00);
            $table->decimal('total_parts_cost', 12, 2)->default(0.00);
            $table->decimal('total_cost', 12, 2)->default(0.00);

            $table->date('scheduled_date')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->uuid('assigned_mechanic_id')->nullable()->index();
            $table->foreign('assigned_mechanic_id')->references('id')->on('users')->nullOnDelete();

            $table->uuid('completed_by')->nullable()->index();
            $table->foreign('completed_by')->references('id')->on('users')->nullOnDelete();

            $table->uuid('created_by')->nullable()->index();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'work_order_number'], 'wo_org_num_uniq');
            $table->index(['organization_id', 'status'], 'wo_org_status_idx');
        });

        Schema::create('work_order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('work_order_id')->index();
            $table->foreign('work_order_id')->references('id')->on('work_orders')->cascadeOnDelete();

            $table->string('item_type', 30)->default('part'); // part, labor, misc
            $table->string('part_number', 100)->nullable();
            $table->string('description');
            $table->decimal('quantity', 8, 2)->default(1.00);
            $table->decimal('unit_cost', 12, 2)->default(0.00);
            $table->decimal('total_cost', 12, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('vehicle_inspections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('inspection_number', 50);

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->uuid('truck_id')->nullable()->index();
            $table->foreign('truck_id')->references('id')->on('trucks')->nullOnDelete();

            $table->uuid('trailer_id')->nullable()->index();
            $table->foreign('trailer_id')->references('id')->on('trailers')->nullOnDelete();

            $table->string('inspection_type', 30)->default('pre_trip')->index(); // pre_trip, post_trip, dot_roadside
            $table->integer('odometer_reading')->nullable();

            $table->string('condition_status', 30)->default('satisfactory')->index(); // satisfactory, defects_corrected, defects_uncorrected
            $table->boolean('has_critical_defects')->default(false)->index();
            $table->boolean('certified_by_driver')->default(true);

            $table->string('mechanic_signature_name')->nullable();
            $table->dateTime('mechanic_signed_at')->nullable();

            $table->text('remarks')->nullable();
            $table->string('location')->nullable();
            $table->dateTime('inspected_at')->useCurrent();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'inspection_number'], 'dvir_org_num_uniq');
            $table->index(['organization_id', 'condition_status'], 'dvir_org_status_idx');
        });

        Schema::create('inspection_defects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('inspection_id')->index();
            $table->foreign('inspection_id')->references('id')->on('vehicle_inspections')->cascadeOnDelete();

            $table->string('component', 50); // brakes, tires, lights, steering, coupling, suspension, windshield, engine, exhaust, other
            $table->string('severity', 30)->default('minor')->index(); // minor, major, critical_out_of_service
            $table->text('description');

            $table->boolean('is_corrected')->default(false)->index();
            $table->dateTime('corrected_at')->nullable();
            $table->uuid('corrected_by')->nullable()->index();
            $table->foreign('corrected_by')->references('id')->on('users')->nullOnDelete();

            $table->uuid('work_order_id')->nullable()->index();
            $table->foreign('work_order_id')->references('id')->on('work_orders')->nullOnDelete();

            $table->timestamps();
        });

        Schema::create('safety_incidents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('incident_number', 50);

            $table->uuid('driver_id')->nullable()->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->nullOnDelete();

            $table->uuid('truck_id')->nullable()->index();
            $table->foreign('truck_id')->references('id')->on('trucks')->nullOnDelete();

            $table->uuid('trailer_id')->nullable()->index();
            $table->foreign('trailer_id')->references('id')->on('trailers')->nullOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->string('incident_type', 50)->index(); // collision, citation, spill, injury, cargo_theft, equipment_damage, near_miss
            $table->string('severity', 30)->default('medium')->index(); // low, medium, high, critical_dot_recordable
            $table->string('status', 30)->default('open')->index(); // open, under_investigation, closed

            $table->dateTime('incident_date');
            $table->string('location');
            $table->string('city')->nullable();
            $table->string('state', 10)->nullable();

            $table->string('police_report_number', 100)->nullable();
            $table->string('issuing_agency')->nullable();
            $table->boolean('is_preventable')->nullable();
            $table->boolean('is_dot_recordable')->default(false)->index();

            $table->text('description');
            $table->text('action_plan')->nullable();
            $table->decimal('claim_cost_estimate', 12, 2)->default(0.00);

            $table->uuid('reported_by')->nullable()->index();
            $table->foreign('reported_by')->references('id')->on('users')->nullOnDelete();

            $table->uuid('investigated_by')->nullable()->index();
            $table->foreign('investigated_by')->references('id')->on('users')->nullOnDelete();

            $table->dateTime('closed_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'incident_number'], 'saf_org_num_uniq');
            $table->index(['organization_id', 'status', 'severity'], 'saf_org_stat_sev_idx');
        });

        Schema::create('driver_drug_tests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->string('test_type', 50)->index(); // pre_employment, random, post_accident, reasonable_suspicion, return_to_duty, follow_up
            $table->date('test_date')->index();
            $table->string('result', 30)->default('pending')->index(); // negative, positive, refusal, dilute, pending
            $table->string('testing_lab_name')->nullable();
            $table->boolean('clearinghouse_reported')->default(false);
            $table->dateTime('mro_verified_at')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'driver_id', 'result'], 'drug_test_org_drv_res_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_drug_tests');
        Schema::dropIfExists('safety_incidents');
        Schema::dropIfExists('inspection_defects');
        Schema::dropIfExists('vehicle_inspections');
        Schema::dropIfExists('work_order_items');
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('maintenance_schedules');
    }
};
