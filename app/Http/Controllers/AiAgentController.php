<?php

namespace App\Http\Controllers;

use App\Models\AiRecommendation;
use App\Models\AiSession;
use App\Models\Document;
use App\Models\Driver;
use App\Models\Load;
use App\Services\AI\AiCopilotService;
use App\Services\AI\InboundQueryService;
use App\Services\AI\LoadScoringService;
use App\Services\AI\OcrAccountingAuditService;
use App\Services\AI\OutboundNegotiationService;
use App\Services\AI\RevenueAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AiAgentController extends Controller
{
    public function __construct(
        protected OutboundNegotiationService $negotiationService,
        protected InboundQueryService $inboundService,
        protected LoadScoringService $scoringService,
        protected RevenueAnalyticsService $revenueService,
        protected OcrAccountingAuditService $ocrService,
        protected AiCopilotService $copilotService
    ) {}

    /**
     * AGT-01: Start new negotiation session for a broker freight offer.
     */
    public function startNegotiation(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'load_id' => ['nullable', 'uuid', 'exists:loads,id'],
            'customer_id' => ['nullable', 'uuid', 'exists:customers,id'],
            'broker_name' => ['required', 'string', 'max:255'],
            'broker_email' => ['nullable', 'email', 'max:255'],
            'broker_phone' => ['nullable', 'string', 'max:50'],
            'channel' => ['nullable', 'string', 'in:email,chat,voice,edi'],
        ]);

        $session = $this->negotiationService->startSession($validated, auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Negotiation session started.',
                'session' => $session,
            ], 201);
        }

        return redirect()->route('ai.command_center')->with('success', "Negotiation session with {$session->broker_name} opened.");
    }

    /**
     * AGT-02: Process negotiation turn (Model I Outbound Agent).
     * Enforces BR-016 (Floor Rate) and BR-017 (Equipment Lock).
     */
    public function negotiationTurn(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'uuid', 'exists:ai_sessions,id'],
            'message' => ['required', 'string'],
            'offered_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $session = AiSession::findOrFail($validated['session_id']);
        $this->authorizeTenantAccess($session);

        $result = $this->negotiationService->processTurn(
            session: $session,
            brokerMessage: $validated['message'],
            brokerOfferedRate: ! empty($validated['offered_rate']) ? (float) $validated['offered_rate'] : null,
            actor: auth()->user()
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('success', "Agent counter-offer calculated: \${$result['counter_rate']}");
    }

    /**
     * AGT-03: Answer inbound status/ETA query from broker or shipper (Model II).
     * Enforces BR-018 & BR-019.
     */
    public function inboundQuery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string'],
        ]);

        $result = $this->inboundService->answerQuery(
            prompt: $validated['prompt'],
            actor: auth()->user()
        );

        return response()->json($result);
    }

    /**
     * AGT-04: Score and rank candidate loads for a driver to minimize deadhead.
     */
    public function scoredCandidates(Request $request): JsonResponse
    {
        $driverId = $request->input('driver_id');
        $driver = $driverId ? Driver::findOrFail($driverId) : Driver::where('status', 'active')->first();

        if (! $driver) {
            return response()->json(['candidates' => []]);
        }

        $candidates = $this->scoringService->scoreCandidateLoads($driver);

        return response()->json([
            'driver' => $driver->full_name,
            'driver_id' => $driver->id,
            'candidates_count' => count($candidates),
            'candidates' => $candidates,
        ]);
    }

    /**
     * AGT-05: Revenue & System Margin Analysis (Rule-based agent).
     */
    public function marginAnalysis(Request $request): JsonResponse
    {
        $orgId = auth()->user()->organization_id;
        $analysis = $this->revenueService->analyzeMargins($orgId);

        return response()->json($analysis);
    }

    /**
     * AGT-06: Audit Rate Con / BOL document with OCR (BR-020).
     */
    public function ocrAudit(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'document_id' => ['required', 'uuid', 'exists:documents,id'],
            'load_id' => ['nullable', 'uuid', 'exists:loads,id'],
        ]);

        $doc = Document::findOrFail($validated['document_id']);
        $this->authorizeTenantAccess($doc);

        $load = ! empty($validated['load_id']) ? Load::find($validated['load_id']) : null;

        $extraction = $this->ocrService->auditDocument($doc, $load);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Document audited via OCR parser.',
                'extraction' => $extraction,
            ]);
        }

        return back()->with('success', "OCR Audit completed. Confidence: {$extraction->confidence_score}");
    }

    /**
     * AI-01: AI Copilot Chat with RBAC Scoping (BR-012).
     */
    public function copilotChat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'max:500'],
        ]);

        $result = $this->copilotService->chat(auth()->user(), $validated['query']);

        return response()->json($result);
    }

    /**
     * AI-02: Human Review Action on High-Risk AI Recommendation (BR-013).
     */
    public function actRecommendation(Request $request, AiRecommendation $recommendation): JsonResponse|RedirectResponse
    {
        $this->authorizeTenantAccess($recommendation);

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:approve,reject'],
            'review_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $status = $validated['action'] === 'approve' ? AiRecommendation::STATUS_APPROVED : AiRecommendation::STATUS_REJECTED;

        $recommendation->update([
            'status' => $status,
            'acted_by' => auth()->id(),
            'review_notes' => $validated['review_notes'] ?? null,
            'acted_at' => now(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Recommendation marked as {$status}.",
                'recommendation' => $recommendation,
            ]);
        }

        return back()->with('success', "AI Recommendation #{$recommendation->id} {$status}.");
    }

    protected function authorizeTenantAccess($model): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $model->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
