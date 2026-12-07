<?php

namespace App\Services\AI;

use App\Models\Load;
use App\Models\User;
use App\Services\AI\Guardrails\GroundedAnswerGuardrail;
use App\Services\AuditService;

class InboundQueryService
{
    public function __construct(
        protected GroundedAnswerGuardrail $groundedGuardrail,
        protected AuditService $auditService
    ) {}

    /**
     * AGT-03: Process inbound status/ETA query from broker or shipper (Model II).
     * Enforces BR-018 (Inbound Grounding) & BR-019 (Zero Speculation).
     */
    public function answerQuery(string $prompt, ?string $organizationId = null, ?User $actor = null): array
    {
        $orgId = $organizationId ?? $actor?->organization_id ?? auth()->user()?->organization_id;

        // Step 1: Detect Load Number entity in query (e.g. LD-202611-0001 or #LD-...)
        $loadNumber = null;
        if (preg_match('/(LD-[0-9]{6}-[0-9]{4})/i', $prompt, $matches)) {
            $loadNumber = strtoupper($matches[1]);
        } elseif (preg_match('/load\s*#?\s*([a-z0-9\-]+)/i', $prompt, $matches)) {
            $loadNumber = strtoupper($matches[1]);
        }

        // Step 2: Retrieve verified database record via RAG
        $load = null;
        $verifiedContext = null;
        $isGrounded = false;

        if ($loadNumber) {
            $load = Load::where('organization_id', $orgId)
                ->where('load_number', $loadNumber)
                ->with(['stops', 'driver', 'truck', 'trackingEvents' => fn ($q) => $q->latest()->take(1)])
                ->first();
        }

        if ($load) {
            $lastPing = $load->trackingEvents->first();
            $destStop = $load->deliveryStop();
            $originStop = $load->pickupStop();

            // Check if GPS is recent (within 3 hours)
            $isGpsRecent = $lastPing && $lastPing->recorded_at->gte(now()->subHours(3));

            if (str_contains(strtolower($prompt), 'eta') || str_contains(strtolower($prompt), 'when') || str_contains(strtolower($prompt), 'delivery')) {
                // Querying ETA or delivery time
                if ($load->status === Load::STATUS_DELIVERED || $load->status === Load::STATUS_PAID) {
                    $verifiedContext = "Load {$load->load_number} was completed and delivered at {$destStop?->facility_name} ({$destStop?->city}, {$destStop?->state}).";
                    $isGrounded = true;
                } elseif ($isGpsRecent && $destStop) {
                    $verifiedContext = "Load {$load->load_number} is currently {$load->status}. Last verified GPS position was near {$lastPing->address_reverse_geo} (Speed: {$lastPing->speed_mph} mph) at {$lastPing->recorded_at->format('H:i')}. Scheduled delivery at {$destStop->facility_name}.";
                    $isGrounded = true;
                } else {
                    // BR-019: GPS is offline or unverified -> Zero speculation!
                    $verifiedContext = null;
                    $isGrounded = false;
                }
            } elseif (str_contains(strtolower($prompt), 'where') || str_contains(strtolower($prompt), 'location') || str_contains(strtolower($prompt), 'status')) {
                // Querying location or status
                if ($isGpsRecent) {
                    $verifiedContext = "Load {$load->load_number} status is {$load->status}. Tractor unit #{$load->truck?->unit_number} operated by driver {$load->driver?->full_name}. Verified location: lat {$lastPing->latitude}, lng {$lastPing->longitude} recorded {$lastPing->recorded_at->diffForHumans()}.";
                    $isGrounded = true;
                } elseif ($load->status === Load::STATUS_DELIVERED) {
                    $verifiedContext = "Load {$load->load_number} has been delivered at destination ({$destStop?->city}, {$destStop?->state}).";
                    $isGrounded = true;
                } else {
                    // Staged or GPS offline
                    $verifiedContext = null;
                    $isGrounded = false;
                }
            } else {
                $verifiedContext = "Load {$load->load_number} is in status [{$load->status}] for customer {$load->customer?->name}. Route: {$originStop?->city}, {$originStop?->state} to {$destStop?->city}, {$destStop?->state}.";
                $isGrounded = true;
            }
        }

        // Step 3: Run through GroundedAnswerGuardrail (Enforcing BR-018 & BR-019)
        $finalAnswer = $this->groundedGuardrail->sanitizeResponse(
            verifiedData: $verifiedContext,
            llmResponse: $verifiedContext,
            promptText: $prompt,
            organizationId: $orgId,
            category: 'inbound_qa'
        );

        $this->auditService->log(
            action: 'ai.inbound_query_evaluated',
            auditableType: Load::class,
            auditableId: $load?->id,
            oldValues: ['prompt' => $prompt],
            newValues: ['answer' => $finalAnswer, 'is_grounded' => $isGrounded],
            flags: ['ai_action' => true, 'fallback_triggered' => ! $isGrounded],
            organizationId: $orgId
        );

        return [
            'prompt' => $prompt,
            'load_number' => $loadNumber,
            'is_grounded' => $isGrounded,
            'answer' => $finalAnswer,
        ];
    }
}
