<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentAccessLog;
use App\Models\Load;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class DocumentService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Store uploaded document in private storage and create database record.
     */
    public function upload(
        UploadedFile $file,
        Model $documentable,
        string $category,
        ?User $uploader = null
    ): Document {
        $orgId = $documentable->organization_id ?? auth()->user()?->organization_id;
        $uuid = (string) Str::uuid();
        $extension = $file->getClientOriginalExtension();
        $safeName = $file->getClientOriginalName();
        $storedPath = "tenants/{$orgId}/documents/{$uuid}.{$extension}";

        Storage::disk('local')->putFileAs(
            "tenants/{$orgId}/documents",
            $file,
            "{$uuid}.{$extension}"
        );

        $document = Document::create([
            'organization_id' => $orgId,
            'documentable_type' => get_class($documentable),
            'documentable_id' => $documentable->id,
            'category' => $category,
            'file_name' => $safeName,
            'file_path' => $storedPath,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size_bytes' => $file->getSize(),
            'status' => Document::STATUS_UPLOADED,
            'uploaded_by' => $uploader?->id,
        ]);

        $this->auditService->log(
            action: 'document.uploaded',
            auditableType: Document::class,
            auditableId: $document->id,
            oldValues: null,
            newValues: [
                'file_name' => $safeName,
                'category' => $category,
                'documentable_type' => get_class($documentable),
                'documentable_id' => $documentable->id,
            ],
            flags: ['document_action' => true],
            organizationId: $orgId
        );

        return $document;
    }

    /**
     * Generate time-limited signed URL for secure download (BR-011).
     */
    public function generateSignedUrl(Document $document, int $expirationMinutes = 15): string
    {
        $this->logAccess($document, 'signed_url_generated');

        return URL::temporarySignedRoute(
            'documents.download',
            now()->addMinutes($expirationMinutes),
            ['document' => $document->id]
        );
    }

    /**
     * Record an access event for a document.
     */
    public function logAccess(Document $document, string $action): DocumentAccessLog
    {
        return DocumentAccessLog::create([
            'organization_id' => $document->organization_id,
            'document_id' => $document->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Verify a proof of delivery (POD) document.
     */
    public function verifyPod(Document $document, ?User $verifier = null): Document
    {
        $oldStatus = $document->status;
        $document->update([
            'status' => Document::STATUS_VERIFIED,
            'verified_at' => now(),
            'verified_by' => $verifier?->id ?? auth()->id(),
        ]);

        // If parent is a load, also update load pod verification
        if ($document->documentable instanceof Load) {
            $document->documentable->update(['is_pod_verified' => true]);
        }

        $this->auditService->log(
            action: 'document.pod_verified',
            auditableType: Document::class,
            auditableId: $document->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => Document::STATUS_VERIFIED],
            flags: ['financial_prerequisite' => true],
            organizationId: $document->organization_id
        );

        return $document;
    }
}
