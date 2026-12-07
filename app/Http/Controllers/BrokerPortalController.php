<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Load;
use App\Models\PortalActivityLog;
use App\Services\DocumentService;
use App\Services\PortalAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrokerPortalController extends Controller
{
    public function __construct(
        protected PortalAuthService $portalAuthService,
        protected DocumentService $documentService
    ) {}

    /**
     * Freight Broker / Carrier Partner Portal - Active Freight Board.
     */
    public function index(Request $request): View|JsonResponse
    {
        $portalUser = app('portal_user');

        $query = Load::where('organization_id', $portalUser->organization_id)
            ->with(['stops', 'documents'])
            ->latest('updated_at');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('load_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        $loads = $query->paginate(15)->withQueryString();

        $this->portalAuthService->logActivity($portalUser, PortalActivityLog::ACTION_VIEW_LOAD);

        if ($request->wantsJson()) {
            return response()->json([
                'portal_user' => $portalUser,
                'loads' => $loads,
            ]);
        }

        return view('portal.broker.index', compact('portalUser', 'loads'));
    }

    /**
     * View broker load detail with POD download.
     */
    public function show(Request $request, Load $load): View|JsonResponse
    {
        $portalUser = app('portal_user');

        if ($load->organization_id !== $portalUser->organization_id) {
            abort(404);
        }

        $load->load(['stops', 'documents']);

        $this->portalAuthService->logActivity(
            user: $portalUser,
            action: PortalActivityLog::ACTION_TRACK_SHIPMENT,
            resourceType: 'load',
            resourceId: $load->id
        );

        if ($request->wantsJson()) {
            return response()->json($load);
        }

        return view('portal.broker.show', compact('portalUser', 'load'));
    }

    /**
     * Download signed POD/BOL.
     */
    public function downloadDocument(Document $document): RedirectResponse
    {
        $portalUser = app('portal_user');

        if ($document->organization_id !== $portalUser->organization_id) {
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
