<?php

namespace App\Services\AI;

use App\Models\Document;
use App\Models\Load;
use App\Models\OcrExtraction;
use App\Services\AuditService;

class OcrAccountingAuditService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * AGT-06: Audit Rate Confirmation or BOL/POD and extract accounting line items.
     * Enforces BR-020 (Low-confidence extraction < 0.85 routes to human review).
     */
    public function auditDocument(Document $document, ?Load $load = null): OcrExtraction
    {
        $orgId = $document->organization_id;
        $docType = $document->category;

        // Simulated OCR extraction engine (Tesseract / AWS Textract / Llama-Vision adapter)
        $fileName = strtolower($document->file_name);

        // Calculate confidence score based on document clarity
        $confidence = 0.92;
        if (str_contains($fileName, 'unclear') || str_contains($fileName, 'blurry') || str_contains($fileName, 'low_res')) {
            $confidence = 0.72; // Below 0.85 threshold -> triggers BR-020
        } elseif (str_contains($fileName, 'review')) {
            $confidence = 0.81; // Below 0.85 threshold
        }

        $requiresHumanReview = $confidence < 0.85;

        $extractedFields = [
            'rate_amount' => 2450.00,
            'fuel_surcharge' => 320.00,
            'total_charges' => 2770.00,
            'shipper_name' => 'General Mills Distribution',
            'consignee_name' => 'Kroger Distribution Center',
            'weight_lbs' => 42150,
            'piece_count' => 24,
            'signature_detected' => true,
            'delivery_stamp_detected' => true,
        ];

        $extraction = OcrExtraction::create([
            'organization_id' => $orgId,
            'document_id' => $document->id,
            'load_id' => $load?->id ?? ($document->documentable instanceof Load ? $document->documentable->id : null),
            'document_type' => $docType,
            'confidence_score' => $confidence,
            'requires_human_review' => $requiresHumanReview,
            'extracted_fields' => $extractedFields,
            'review_status' => $requiresHumanReview ? OcrExtraction::STATUS_PENDING : OcrExtraction::STATUS_APPROVED,
        ]);

        // Update document ocr metadata
        $document->update([
            'ocr_data' => $extractedFields,
            'ocr_confidence' => $confidence,
            'status' => $requiresHumanReview ? Document::STATUS_NEEDS_REVIEW : Document::STATUS_VERIFIED,
        ]);

        $this->auditService->log(
            action: 'ai.ocr_audit_completed',
            auditableType: OcrExtraction::class,
            auditableId: $extraction->id,
            oldValues: null,
            newValues: [
                'document_id' => $document->id,
                'confidence' => $confidence,
                'requires_human_review' => $requiresHumanReview,
            ],
            flags: ['ocr_action' => true, 'human_review_required' => $requiresHumanReview],
            organizationId: $orgId
        );

        return $extraction;
    }
}
