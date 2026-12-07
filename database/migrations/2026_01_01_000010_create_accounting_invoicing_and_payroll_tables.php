<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Phase 4: Accounting, Invoicing & Payroll.
     */
    public function up(): void
    {
        Schema::create('factoring_companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->decimal('fee_percentage', 5, 2)->default(3.00);
            $table->text('remit_to_address')->nullable();
            $table->string('status', 20)->default('active')->index(); // active, inactive
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('factoring_schedules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('factoring_company_id')->index();
            $table->foreign('factoring_company_id')->references('id')->on('factoring_companies')->cascadeOnDelete();

            $table->string('schedule_number', 50);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->decimal('total_fee', 12, 2)->default(0.00);
            $table->decimal('net_advance', 12, 2)->default(0.00);
            $table->string('status', 30)->default('submitted')->index(); // submitted, funded, rejected
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('funded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'schedule_number'], 'fsc_org_num_uniq');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('load_id')->index();
            $table->foreign('load_id')->references('id')->on('loads')->cascadeOnDelete();

            $table->uuid('customer_id')->index();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('invoice_number', 50);
            $table->string('status', 30)->default('draft')->index(); // draft, pending_approval, approved, sent, partially_paid, paid, disputed, void
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->decimal('balance_due', 12, 2)->default(0.00);
            $table->decimal('paid_amount', 12, 2)->default(0.00);

            $table->integer('payment_terms_days')->default(30);
            $table->date('issue_date');
            $table->date('due_date');

            $table->timestamp('approved_at')->nullable();
            $table->uuid('approved_by')->nullable()->index();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamp('sent_at')->nullable();

            $table->timestamp('voided_at')->nullable();
            $table->uuid('voided_by')->nullable()->index();
            $table->foreign('voided_by')->references('id')->on('users')->nullOnDelete();
            $table->text('void_reason')->nullable();

            $table->uuid('factoring_company_id')->nullable()->index();
            $table->foreign('factoring_company_id')->references('id')->on('factoring_companies')->nullOnDelete();

            $table->uuid('factoring_schedule_id')->nullable()->index();
            $table->foreign('factoring_schedule_id')->references('id')->on('factoring_schedules')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable()->index();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->uuid('updated_by')->nullable()->index();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'invoice_number'], 'inv_org_num_uniq');
            $table->index(['organization_id', 'status'], 'inv_org_status_idx');
            $table->index(['organization_id', 'load_id'], 'inv_org_load_idx');
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('invoice_id')->index();
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();

            $table->string('item_type', 50)->default('base_freight'); // base_freight, fuel_surcharge, detention, layover, lumper, stop_off, toll, other
            $table->string('description');
            $table->decimal('quantity', 8, 2)->default(1.00);
            $table->decimal('rate', 12, 2)->default(0.00);
            $table->decimal('amount', 12, 2)->default(0.00);
            $table->timestamps();

            $table->index(['invoice_id', 'item_type'], 'inv_items_inv_type_idx');
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('customer_id')->index();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();

            $table->string('payment_number', 50);
            $table->string('payment_method', 30)->default('check'); // check, ach, wire, credit_card, factoring, cash
            $table->string('reference_number', 100)->nullable();
            $table->decimal('amount', 12, 2)->default(0.00);
            $table->decimal('unallocated_amount', 12, 2)->default(0.00);
            $table->date('payment_date');
            $table->string('status', 30)->default('received')->index(); // received, partially_allocated, allocated, void
            $table->string('idempotency_key', 100)->nullable()->index();
            $table->text('notes')->nullable();

            $table->uuid('received_by')->nullable()->index();
            $table->foreign('received_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'payment_number'], 'pay_org_num_uniq');
            $table->index(['organization_id', 'status'], 'pay_org_status_idx');
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('payment_id')->index();
            $table->foreign('payment_id')->references('id')->on('invoice_payments')->cascadeOnDelete();

            $table->uuid('invoice_id')->index();
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();

            $table->decimal('amount', 12, 2);
            $table->timestamp('allocated_at')->useCurrent();
            $table->uuid('allocated_by')->nullable()->index();
            $table->foreign('allocated_by')->references('id')->on('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'invoice_id'], 'alloc_pay_inv_idx');
        });

        Schema::create('driver_settlements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('driver_id')->index();
            $table->foreign('driver_id')->references('id')->on('drivers')->cascadeOnDelete();

            $table->string('settlement_number', 50);
            $table->date('pay_period_start');
            $table->date('pay_period_end');

            $table->decimal('total_miles', 10, 2)->default(0.00);
            $table->decimal('gross_pay', 12, 2)->default(0.00);
            $table->decimal('total_deductions', 12, 2)->default(0.00);
            $table->decimal('total_reimbursements', 12, 2)->default(0.00);
            $table->decimal('net_pay', 12, 2)->default(0.00);

            $table->string('status', 30)->default('draft')->index(); // draft, pending_approval, approved, paid, void
            $table->date('payment_date')->nullable();
            $table->string('payment_reference', 100)->nullable();

            $table->timestamp('approved_at')->nullable();
            $table->uuid('approved_by')->nullable()->index();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();

            $table->text('notes')->nullable();
            $table->uuid('created_by')->nullable()->index();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'driver_id', 'pay_period_start', 'pay_period_end'], 'set_org_drv_period_uniq');
            $table->unique(['organization_id', 'settlement_number'], 'set_org_num_uniq');
            $table->index(['organization_id', 'status'], 'set_org_status_idx');
        });

        Schema::create('settlement_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('settlement_id')->index();
            $table->foreign('settlement_id')->references('id')->on('driver_settlements')->cascadeOnDelete();

            $table->uuid('load_id')->nullable()->index();
            $table->foreign('load_id')->references('id')->on('loads')->nullOnDelete();

            $table->string('description');
            $table->string('pay_type', 30)->default('per_mile'); // per_mile, percentage, hourly, flat, accessorial, stop_pay
            $table->decimal('quantity', 10, 2)->default(1.00);
            $table->decimal('rate', 12, 2)->default(0.00);
            $table->decimal('amount', 12, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('settlement_deductions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('settlement_id')->index();
            $table->foreign('settlement_id')->references('id')->on('driver_settlements')->cascadeOnDelete();

            $table->string('deduction_type', 50)->default('fuel_card'); // fuel_card, cash_advance, insurance, truck_lease, maintenance, escrow, other
            $table->string('description');
            $table->decimal('amount', 12, 2)->default(0.00);
            $table->string('reference_number', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('transaction_type', 50)->index(); // invoice_created, invoice_approved, invoice_voided, payment_received, payment_allocated, settlement_generated, settlement_approved, settlement_paid, adjustment
            $table->string('reference_type', 50)->index(); // invoice, payment, settlement
            $table->uuid('reference_id')->index();
            $table->decimal('amount', 12, 2);
            $table->string('debit_credit', 10); // debit, credit
            $table->uuid('actor_id')->nullable()->index();
            $table->foreign('actor_id')->references('id')->on('users')->nullOnDelete();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['organization_id', 'transaction_type', 'created_at'], 'fin_tx_org_type_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('settlement_deductions');
        Schema::dropIfExists('settlement_items');
        Schema::dropIfExists('driver_settlements');
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('factoring_schedules');
        Schema::dropIfExists('factoring_companies');
    }
};
