<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Truck;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        protected DocumentService $documentService
    ) {}

    /**
     * DOC-01: Upload categorized document.
     */
    public function upload(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'documentable_type' => ['required', 'string', 'in:load,customer,driver,truck'],
            'documentable_id' => ['required', 'uuid'],
            'category' => ['required', 'string', 'in:rate_confirmation,bill_of_lading,proof_of_delivery,lumper_receipt,scale_ticket,fuel_receipt,inspection_report,cdl_copy,medical_card,insurance_certificate,other'],
            'file' => ['required', 'file', 'max:15360', 'mimes:pdf,png,jpg,jpeg,tiff'], // Max 15MB
        ]);

        $typeMap = [
            'load' => Load::class,
            'customer' => Customer::class,
            'driver' => Driver::class,
            'truck' => Truck::class,
        ];

        $modelClass = $typeMap[$validated['documentable_type']];
        $model = $modelClass::findOrFail($validated['documentable_id']);

        $document = $this->documentService->upload(
            file: $request->file('file'),
            documentable: $model,
            category: $validated['category'],
            uploader: auth()->user()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Document uploaded successfully.',
                'document' => $document,
                'download_url' => $this->documentService->generateSignedUrl($document),
            ], 201);
        }

        return back()->with('success', "Document '{$document->file_name}' uploaded successfully.");
    }

    /**
     * DOC-01: Download document securely via signed URL (BR-011).
     */
    public function download(Request $request, Document $document): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Document download URL is invalid or has expired.');
        }

        if ($document->organization_id !== auth()->user()?->organization_id) {
            abort(404, 'Document not found.');
        }

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Stored file not found.');
        }

        $this->documentService->logAccess($document, 'download');

        return Storage::disk('local')->download(
            $document->file_path,
            $document->file_name,
            ['Content-Type' => $document->mime_type]
        );
    }

    /**
     * DOC-01: Generate time-limited signed URL for a document.
     */
    public function getSignedUrl(Document $document): JsonResponse|RedirectResponse
    {
        $signedUrl = $this->documentService->generateSignedUrl($document);

        if (request()->wantsJson()) {
            return response()->json([
                'document_id' => $document->id,
                'signed_url' => $signedUrl,
                'expires_at' => now()->addMinutes(15)->toIso8601String(),
            ]);
        }

        return redirect()->away($signedUrl);
    }

    /**
     * Verify Proof of Delivery (POD).
     */
    public function verifyPod(Document $document): RedirectResponse|JsonResponse
    {
        if ($document->category !== Document::CATEGORY_PROOF_OF_DELIVERY) {
            abort(422, 'Only proof of delivery documents can be verified as POD.');
        }

        $this->documentService->verifyPod($document, auth()->user());

        if (request()->wantsJson()) {
            return response()->json([
                'message' => 'POD verified successfully.',
                'document' => $document,
            ]);
        }

        return back()->with('success', 'POD verified successfully. Load marked ready for billing.');
    }
}
