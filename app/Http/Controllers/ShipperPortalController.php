<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\PortalActivityLog;
use App\Services\DocumentService;
use App\Services\PortalAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipperPortalController extends Controller
{
    public function __construct(
        protected PortalAuthService $portalAuthService,
        protected DocumentService $documentService
    ) {}

    /**
     * POR-01 & SCR-110: Shipper External Portal - Load Visibility Dashboard.
     * Guaranteed Customer-Isolation: Only loads for the authenticated portal user's customer_id.
     */
    public function index(Request $request): View|JsonResponse
    {
        $portalUser = app('portal_user');
        $customer = $portalUser->customer;

        $query = Load::where('organization_id', $portalUser->organization_id)
            ->where('customer_id', $portalUser->customer_id)
            ->with(['stops', 'documents'])
            ->latest('updated_at');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('load_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        $loads = $query->paginate(15)->withQueryString();

        $metrics = [
            'active_shipments' => Load::where('organization_id', $portalUser->organization_id)
                ->where('customer_id', $portalUser->customer_id)
                ->whereNotIn('status', [Load::STATUS_PAID, Load::STATUS_CANCELLED])
                ->count(),
            'delivered_today' => Load::where('organization_id', $portalUser->organization_id)
                ->where('customer_id', $portalUser->customer_id)
                ->whereIn('status', [Load::STATUS_DELIVERED, Load::STATUS_POD_PENDING, Load::STATUS_POD_RECEIVED, Load::STATUS_POD_VERIFIED])
                ->whereDate('updated_at', today())
                ->count(),
            'open_invoices_count' => Invoice::where('organization_id', $portalUser->organization_id)
                ->where('customer_id', $portalUser->customer_id)
                ->whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_VOID])
                ->count(),
        ];

        $this->portalAuthService->logActivity($portalUser, PortalActivityLog::ACTION_VIEW_LOAD);

        if ($request->wantsJson()) {
            return response()->json([
                'customer' => $customer,
                'loads' => $loads,
                'metrics' => $metrics,
            ]);
        }

        return view('portal.shipper.index', compact('portalUser', 'customer', 'loads', 'metrics'));
    }

    /**
     * View shipment detail with real-time stops, delivery milestones, and tracking breadcrumbs.
     */
    public function show(Request $request, Load $load): View|JsonResponse
    {
        $portalUser = app('portal_user');

        // Security check: must belong to portal user's customer and tenant
        if ($load->organization_id !== $portalUser->organization_id || $load->customer_id !== $portalUser->customer_id) {
            abort(404, 'Shipment not found.');
        }

        $load->load(['stops', 'documents', 'trackingEvents' => fn ($q) => $q->latest()->take(10)]);

        $this->portalAuthService->logActivity(
            user: $portalUser,
            action: PortalActivityLog::ACTION_TRACK_SHIPMENT,
            resourceType: 'load',
            resourceId: $load->id
        );

        if ($request->wantsJson()) {
            return response()->json($load);
        }

        return view('portal.shipper.show', compact('portalUser', 'load'));
    }

    /**
     * View customer invoices.
     */
    public function invoices(Request $request): View|JsonResponse
    {
        $portalUser = app('portal_user');

        $invoices = Invoice::where('organization_id', $portalUser->organization_id)
            ->where('customer_id', $portalUser->customer_id)
            ->whereIn('status', [Invoice::STATUS_APPROVED, Invoice::STATUS_SENT, Invoice::STATUS_PARTIALLY_PAID, Invoice::STATUS_PAID])
            ->with(['load'])
            ->latest('issue_date')
            ->paginate(15);

        $totalBalanceDue = Invoice::where('organization_id', $portalUser->organization_id)
            ->where('customer_id', $portalUser->customer_id)
            ->whereIn('status', [Invoice::STATUS_APPROVED, Invoice::STATUS_SENT, Invoice::STATUS_PARTIALLY_PAID])
            ->sum('balance_due');

        $this->portalAuthService->logActivity($portalUser, PortalActivityLog::ACTION_VIEW_INVOICE);

        if ($request->wantsJson()) {
            return response()->json([
                'invoices' => $invoices,
                'total_balance_due' => $totalBalanceDue,
            ]);
        }

        return view('portal.shipper.invoices', compact('portalUser', 'invoices', 'totalBalanceDue'));
    }

    /**
     * Download signed document (Rate Con, BOL, POD).
     */
    public function downloadDocument(Document $document): RedirectResponse
    {
        $portalUser = app('portal_user');

        // Security check: parent must belong to this customer
        if ($document->organization_id !== $portalUser->organization_id) {
            abort(404);
        }

        if ($document->documentable instanceof Load && $document->documentable->customer_id !== $portalUser->customer_id) {
            abort(404);
        }

        $this->portalAuthService->logActivity(
            user: $portalUser,
            action: PortalActivityLog::ACTION_DOWNLOAD_DOCUMENT,
            resourceType: 'document',
            resourceId: $document->id
        );

        return redirect()->away($this->documentService->generateSignedUrl($document));
    }
}
