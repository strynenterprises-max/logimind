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
        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->string('documentable_type', 100)->index();
            $table->uuid('documentable_id')->index();
            $table->string('category', 50)->index(); // rate_confirmation, bill_of_lading, proof_of_delivery, lumper_receipt, scale_ticket, etc.

            $table->string('file_name');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('status', 30)->default('uploaded')->index(); // uploaded, processing, needs_review, verified, rejected, expired, archived

            $table->json('ocr_data')->nullable();
            $table->decimal('ocr_confidence', 5, 2)->nullable();
            $table->text('rejection_reason')->nullable();

            $table->dateTime('verified_at')->nullable();
            $table->uuid('verified_by')->nullable()->index();
            $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();

            $table->uuid('uploaded_by')->nullable()->index();
            $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'documentable_type', 'documentable_id'], 'docs_org_docable_idx');
            $table->index(['organization_id', 'category', 'status'], 'docs_org_cat_status_idx');
        });

        Schema::create('document_access_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id')->index();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();

            $table->uuid('document_id')->index();
            $table->foreign('document_id')->references('id')->on('documents')->cascadeOnDelete();

            $table->uuid('user_id')->nullable()->index();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->string('action', 50); // view, download, signed_url_generated
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['document_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_access_logs');
        Schema::dropIfExists('documents');
    }
};
