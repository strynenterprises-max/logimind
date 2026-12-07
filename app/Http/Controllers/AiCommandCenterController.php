<?php

namespace App\Http\Controllers;

use App\Models\AiRecommendation;
use App\Models\AiSession;
use App\Models\Driver;
use App\Models\GuardrailEvent;
use App\Models\Load;
use App\Models\OcrExtraction;
use App\Models\Organization;
use App\Services\AI\LoadScoringService;
use App\Services\AI\RevenueAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiCommandCenterController extends Controller
{
    public function __construct(
        protected LoadScoringService $scoringService,
        protected RevenueAnalyticsService $revenueService
    ) {}

    /**
     * AI Command Center.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user?->is_super_admin ?? false);

        $selectedOrgId = $request->input('organization_id');
        $orgId = $isSuperAdmin ? ($selectedOrgId ?: null) : $user?->organization_id;

        // Active negotiations
        $negotiations = AiSession::with(['load', 'customer', 'turns'])
            ->where('session_type', AiSession::TYPE_NEGOTIATION)
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->latest()
            ->paginate(10, ['*'], 'neg_page');

        // Recent guardrail events (BR-016 floor overrides, BR-017 locks)
        $guardrailEvents = GuardrailEvent::with(['session', 'load'])
            ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->latest('created_at')
            ->take(15)
            ->get();

        // Sample deadhead candidate rankings
        $sampleDriver = Driver::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->where('status', 'active')
            ->first() ?? Driver::where('status', 'active')->first();

        $candidateRankings = $sampleDriver ? $this->scoringService->scoreCandidateLoads($sampleDriver, $orgId) : [];

        // Margin Analytics
        $marginAnalytics = $this->revenueService->analyzeMargins($orgId);

        // Pending approvals count for badge
        $pendingApprovalsCount = AiRecommendation::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->where('status', AiRecommendation::STATUS_PENDING)->count();
        $pendingOcrCount = OcrExtraction::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->where('review_status', OcrExtraction::STATUS_PENDING)->count();

        $metrics = [
            'active_negotiations' => AiSession::where('session_type', AiSession::TYPE_NEGOTIATION)
                ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->where('status', 'active')
                ->count(),
            'floor_overrides_today' => GuardrailEvent::where('rule_code', 'BR-016')
                ->when($orgId, fn ($q) => $q->where('organization_id', $orgId))
                ->whereDate('created_at', today())
                ->count(),
            'pending_reviews' => $pendingApprovalsCount + $pendingOcrCount,
            'system_margin_pct' => $marginAnalytics['system_margin_percent'],
            'total_revenue' => $marginAnalytics['total_revenue'],
            'total_operating_cost' => $marginAnalytics['total_operating_cost'],
            'system_net_margin' => $marginAnalytics['system_net_margin'],
            'loads_analyzed' => $marginAnalytics['loads_analyzed'],
            'sub_margin_loads_count' => count($marginAnalytics['sub_margin_loads']),
        ];

        $organizations = $isSuperAdmin ? Organization::orderBy('name')->get() : collect();

        $availableLoads = Load::when($orgId, fn ($q) => $q->where('organization_id', $orgId))
            ->whereIn('status', ['draft', 'quoted', 'booked', 'planned'])
            ->latest()
            ->take(25)
            ->get();

        if ($request->wantsJson()) {
            return response()->json([
                'negotiations' => $negotiations,
                'guardrail_events' => $guardrailEvents,
                'candidate_rankings' => $candidateRankings,
                'margin_analytics' => $marginAnalytics,
                'metrics' => $metrics,
            ]);
        }

        return view('ai.command-center', compact(
            'negotiations',
            'guardrailEvents',
            'candidateRankings',
            'marginAnalytics',
            'metrics',
            'sampleDriver',
            'organizations',
            'selectedOrgId',
            'isSuperAdmin',
            'availableLoads'
        ));
    }

    /**
     * SCR-131: Human-in-the-Loop Review Queue (BR-013 & BR-020).
     */
    public function reviewQueue(Request $request): View|JsonResponse
    {
        // Pending High-Risk AI Recommendations (BR-013)
        $recommendations = AiRecommendation::with(['load', 'session', 'actor'])
            ->where('status', AiRecommendation::STATUS_PENDING)
            ->latest()
            ->paginate(10, ['*'], 'rec_page');

        // Pending Low-Confidence OCR Extractions (< 0.85) (BR-020)
        $ocrExtractions = OcrExtraction::with(['document', 'load', 'reviewer'])
            ->where('review_status', OcrExtraction::STATUS_PENDING)
            ->latest()
            ->paginate(10, ['*'], 'ocr_page');

        $metrics = [
            'pending_ai_recommendations' => AiRecommendation::where('status', AiRecommendation::STATUS_PENDING)->count(),
            'pending_low_conf_ocr' => OcrExtraction::where('review_status', OcrExtraction::STATUS_PENDING)->count(),
            'approved_ytd' => AiRecommendation::where('status', AiRecommendation::STATUS_APPROVED)->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'recommendations' => $recommendations,
                'ocr_extractions' => $ocrExtractions,
                'metrics' => $metrics,
            ]);
        }

        return view('ai.review-queue', compact('recommendations', 'ocrExtractions', 'metrics'));
    }

    /**
     * Approve or edit low-confidence OCR extraction.
     */
    public function approveOcr(Request $request, OcrExtraction $extraction): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:approve,reject,edit'],
            'rate_amount' => ['nullable', 'numeric', 'min:0'],
            'fuel_surcharge' => ['nullable', 'numeric', 'min:0'],
        ]);

        $status = $validated['action'] === 'reject' ? OcrExtraction::STATUS_REJECTED : OcrExtraction::STATUS_APPROVED;

        $fields = $extraction->extracted_fields ?? [];
        if (! empty($validated['rate_amount'])) {
            $fields['rate_amount'] = (float) $validated['rate_amount'];
        }
        if (! empty($validated['fuel_surcharge'])) {
            $fields['fuel_surcharge'] = (float) $validated['fuel_surcharge'];
        }

        $extraction->update([
            'review_status' => $status,
            'extracted_fields' => $fields,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "OCR Extraction marked as {$status}.",
                'extraction' => $extraction,
            ]);
        }

        return back()->with('success', "OCR extraction for document #{$extraction->document_id} {$status}.");
    }
}
