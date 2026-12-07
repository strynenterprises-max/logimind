<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Load;
use App\Services\DocumentService;
use App\Services\LoadStateMachineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PodReviewController extends Controller
{
    public function __construct(
        protected DocumentService $documentService,
        protected LoadStateMachineService $stateMachineService
    ) {}

    /**
     * SCR-063: POD Verification & Billing Review Queue.
     */
    public function index(Request $request): View|JsonResponse
    {
        // Loads that are delivered but awaiting POD verification or ready to invoice
        $reviewQueue = Load::with(['customer', 'driver', 'stops', 'documents'])
            ->whereIn('status', [
                Load::STATUS_DELIVERED,
                Load::STATUS_POD_PENDING,
                Load::STATUS_POD_RECEIVED,
                Load::STATUS_POD_VERIFIED,
                Load::STATUS_READY_TO_INVOICE,
            ])
            ->latest('updated_at')
            ->paginate(15);

        $metrics = [
            'pod_pending' => Load::whereIn('status', [Load::STATUS_DELIVERED, Load::STATUS_POD_PENDING])->count(),
            'pod_received' => Load::where('status', Load::STATUS_POD_RECEIVED)->count(),
            'pod_verified_ready' => Load::whereIn('status', [Load::STATUS_POD_VERIFIED, Load::STATUS_READY_TO_INVOICE])->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'queue' => $reviewQueue,
                'metrics' => $metrics,
            ]);
        }

        return view('billing.pod-review', compact('reviewQueue', 'metrics'));
    }

    /**
     * Verify POD for a load and progress load status to Ready To Invoice.
     */
    public function verifyPod(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($load);

        // Find proof of delivery document if exists
        $podDoc = $load->documents()
            ->where('category', Document::CATEGORY_PROOF_OF_DELIVERY)
            ->latest()
            ->first();

        if ($podDoc) {
            $this->documentService->verifyPod($podDoc, auth()->user());
        } else {
            $load->update(['is_pod_verified' => true]);
        }

        // Advance load to POD Verified & Ready To Invoice
        if ($load->status === Load::STATUS_POD_RECEIVED && $this->stateMachineService->canTransition($load, Load::STATUS_POD_VERIFIED)) {
            $this->stateMachineService->transition($load, Load::STATUS_POD_VERIFIED, auth()->user(), 'POD manually verified in Billing Review Queue');
        }

        if ($this->stateMachineService->canTransition($load, Load::STATUS_READY_TO_INVOICE)) {
            $this->stateMachineService->transition($load, Load::STATUS_READY_TO_INVOICE, auth()->user(), 'Ready to invoice after POD verification');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "POD verified for load {$load->load_number}. Ready for invoicing.",
                'load' => $load->fresh(),
            ]);
        }

        return back()->with('success', "POD verified for load {$load->load_number}. Marked Ready To Invoice.");
    }

    protected function authorizeTenantAccess(Load $load): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $load->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
