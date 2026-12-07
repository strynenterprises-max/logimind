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
        Schema::create('drivers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('user_id')->nullable()->index(); // linked user account for portal/mobile
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('driver_type', 30)->default('company_driver')->index(); // company_driver, owner_operator, team_lead, team_co
            $table->string('pay_type', 20)->default('per_mile'); // per_mile, percentage, hourly, flat
            $table->decimal('pay_rate', 10, 2)->default(0.00);
            $table->string('status', 30)->default('active')->index(); // applicant, onboarding, active, on_leave, suspended, terminated

            $table->string('cdl_number', 50)->nullable();
            $table->string('cdl_state', 10)->nullable();
            $table->date('cdl_expiration_date')->nullable()->index();
            $table->date('medical_card_expiration_date')->nullable()->index();
            $table->date('hire_date')->nullable();
            $table->date('termination_date')->nullable();

            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 50)->nullable();
            $table->text('notes')->nullable();

            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'status']);
        });

        Schema::create('driver_qualifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->string('qualification_type', 50)->index(); // cdl, medical_card, twic, hazmat, tanker, drug_test, mvr, clearinghouse
            $table->string('identifier_number', 100)->nullable();
            $table->string('issuing_authority')->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiration_date')->nullable()->index();
            $table->string('verification_status', 30)->default('pending')->index(); // pending, verified, expired, rejected
            $table->timestamp('verified_at')->nullable();
            $table->uuid('verified_by')->nullable();
            $table->uuid('document_id')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'driver_id', 'qualification_type'], 'drv_qual_org_drv_type_idx');
        });

        Schema::create('trucks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('unit_number', 50);
            $table->string('vin', 20)->index();
            $table->string('make', 50)->nullable();
            $table->string('model', 50)->nullable();
            $table->integer('year')->nullable();
            $table->string('truck_type', 30)->default('semi_tractor'); // semi_tractor, sleeper, day_cab, box_truck, hotshot
            $table->string('license_plate', 30)->nullable();
            $table->string('license_plate_state', 10)->nullable();

            $table->date('registration_expiration_date')->nullable();
            $table->date('annual_inspection_expiration_date')->nullable();
            $table->date('insurance_expiration_date')->nullable();

            $table->integer('current_odometer')->default(0);
            $table->string('fuel_type', 20)->default('diesel');
            $table->string('status', 30)->default('available')->index(); // available, assigned, in_service, in_maintenance, out_of_service, retired

            $table->uuid('assigned_driver_id')->nullable()->index();
            $table->foreign('assigned_driver_id')->references('id')->on('drivers')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'unit_number']);
            $table->index(['organization_id', 'status']);
        });

        Schema::create('trailers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('unit_number', 50);
            $table->string('vin', 20)->nullable()->index();
            $table->string('make', 50)->nullable();
            $table->string('model', 50)->nullable();
            $table->integer('year')->nullable();
            $table->string('trailer_type', 30)->default('dry_van'); // dry_van, reefer, flatbed, step_deck, lowboy, tanker
            $table->integer('length_feet')->default(53);
            $table->boolean('has_liftgate')->default(false);
            $table->string('license_plate', 30)->nullable();
            $table->string('license_plate_state', 10)->nullable();

            $table->date('registration_expiration_date')->nullable();
            $table->date('annual_inspection_expiration_date')->nullable();
            $table->string('status', 30)->default('available')->index(); // available, assigned, in_service, in_maintenance, out_of_service, retired

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'unit_number']);
            $table->index(['organization_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trailers');
        Schema::dropIfExists('trucks');
        Schema::dropIfExists('driver_qualifications');
        Schema::dropIfExists('drivers');
    }
};
