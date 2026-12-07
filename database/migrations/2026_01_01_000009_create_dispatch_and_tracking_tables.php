<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 3: Dispatch & Real-Time Tracking.
     */
    public function up(): void
    {
        Schema::create('dispatches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->uuid('truck_id')->nullable()->index();
            $table->foreign('truck_id')->references('id')->on('trucks')->nullOnDelete();

            $table->uuid('trailer_id')->nullable()->index();
            $table->foreign('trailer_id')->references('id')->on('trailers')->nullOnDelete();

            $table->uuid('dispatcher_id')->nullable()->index();
            $table->foreign('dispatcher_id')->references('id')->on('users')->nullOnDelete();

            $table->string('status', 30)->default('active')->index(); // active, completed, cancelled, reverted
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->boolean('has_safety_override')->default(false);
            $table->text('safety_override_reason')->nullable();
            $table->uuid('safety_override_by')->nullable()->index();
            $table->foreign('safety_override_by')->references('id')->on('users')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status'], 'disp_org_status_idx');
            $table->index(['organization_id', 'driver_id', 'status'], 'disp_org_drv_status_idx');
        });

        Schema::create('driver_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('dispatch_id')->index();
            $table->foreign('dispatch_id')->references('id')->on('dispatches')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->string('assignment_role', 30)->default('primary'); // primary, team_co, relief
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamp('unassigned_at')->nullable();
            $table->string('status', 30)->default('active')->index(); // active, completed, cancelled

            $table->timestamps();

            $table->index(['organization_id', 'driver_id', 'status'], 'drv_asgn_org_drv_status_idx');
        });

        Schema::create('tracking_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->uuid('driver_id')->nullable()->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->nullOnDelete();

            $table->uuid('truck_id')->nullable()->index();
            $table->foreign('truck_id')->references('id')->on('trucks')->nullOnDelete();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_mph', 6, 2)->default(0.00);
            $table->decimal('heading_degrees', 5, 2)->nullable();
            $table->decimal('altitude_feet', 8, 2)->nullable();
            $table->integer('odometer_miles')->nullable();
            $table->integer('battery_level_percent')->nullable();

            $table->string('source', 30)->default('driver_app'); // driver_app, eld_webhook, manual_ping
            $table->string('address_reverse_geo')->nullable();
            $table->timestamp('recorded_at')->useCurrent()->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['load_id', 'recorded_at'], 'trck_load_rec_idx');
            $table->index(['organization_id', 'truck_id', 'recorded_at'], 'trck_org_trk_rec_idx');
        });

        Schema::create('geofences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('name');
            $table->string('geofence_type', 30)->default('circular'); // circular, polygon
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->integer('radius_meters')->default(500); // default 500m / ~0.31 mi
            $table->json('polygon_coordinates')->nullable();

            $table->uuid('customer_location_id')->nullable()->index();
            $table->foreign('customer_location_id')->references('id')->on('customer_locations')->nullOnDelete();

            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active'], 'geo_org_active_idx');
        });

        Schema::create('geofence_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('geofence_id')->index();
            $table->foreign('geofence_id')->references('id')->on('geofences')->cascadeOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->uuid('stop_id')->nullable()->index();
            $table->foreign('stop_id')->references('id')->on('load_stops')->nullOnDelete();

            $table->uuid('driver_id')->nullable()->index();
            $table->uuid('truck_id')->nullable()->index();

            $table->string('event_type', 30)->index(); // enter, exit, dwell
            $table->integer('dwell_minutes')->nullable();
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['load_id', 'event_type'], 'geo_evt_load_type_idx');
        });

        Schema::create('transit_exceptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->string('exception_type', 50)->index(); // delay, breakdown, weather, traffic, accident, missed_appointment, route_deviation
            $table->string('severity', 20)->default('medium')->index(); // low, medium, high, critical
            $table->string('status', 20)->default('open')->index(); // open, in_progress, resolved

            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->integer('estimated_delay_minutes')->default(0);

            $table->timestamp('resolved_at')->nullable();
            $table->uuid('resolved_by')->nullable()->index();
            $table->foreign('resolved_by')->references('id')->on('users')->nullOnDelete();

            $table->uuid('created_by')->nullable()->index();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status', 'severity'], 'exc_org_stat_sev_idx');
        });

        Schema::create('eta_calculations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->uuid('stop_id')->index();
            $table->foreign('stop_id')->references('id')->on('load_stops')->cascadeOnDelete();

            $table->decimal('current_latitude', 10, 7);
            $table->decimal('current_longitude', 10, 7);
            $table->decimal('destination_latitude', 10, 7);
            $table->decimal('destination_longitude', 10, 7);

            $table->decimal('remaining_distance_miles', 8, 2)->default(0.00);
            $table->integer('remaining_duration_minutes')->default(0);

            $table->dateTime('estimated_arrival_at')->index();
            $table->dateTime('appointment_window_end')->nullable();
            $table->integer('delay_minutes')->default(0);
            $table->boolean('is_delayed')->default(false)->index();

            $table->timestamp('calculated_at')->useCurrent();
            $table->timestamps();

            $table->index(['load_id', 'stop_id', 'calculated_at'], 'eta_load_stop_calc_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eta_calculations');
        Schema::dropIfExists('transit_exceptions');
        Schema::dropIfExists('geofence_events');
        Schema::dropIfExists('geofences');
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('driver_assignments');
        Schema::dropIfExists('dispatches');
    }
};
