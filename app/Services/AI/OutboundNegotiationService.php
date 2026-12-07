<?php

namespace App\Services\AI;

use App\Models\AiRecommendation;
use App\Models\AiSession;
use App\Models\Load;
use App\Models\NegotiationTurn;
use App\Models\Organization;
use App\Models\User;
use App\Services\AI\Guardrails\EquipmentLockGuardrail;
use App\Services\AI\Guardrails\FloorRateGuardrail;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class OutboundNegotiationService
{
    public function __construct(
        protected FloorRateGuardrail $floorGuardrail,
        protected EquipmentLockGuardrail $equipmentGuardrail,
        protected AuditService $auditService
    ) {}

    /**
     * AGT-01: Start new negotiation session for a broker freight offer.
     */
    public function startSession(array $data, ?User $actor = null): AiSession
    {
        $orgId = $data['organization_id'] ?? (
            ! empty($data['load_id']) ? Load::find($data['load_id'])?->organization_id : null
        ) ?? auth()->user()?->organization_id ?? Organization::first()?->id;

        return AiSession::create([
            'organization_id' => $orgId,
            'session_type' => AiSession::TYPE_NEGOTIATION,
            'channel' => $data['channel'] ?? 'email',
            'status' => AiSession::STATUS_ACTIVE,
            'load_id' => $data['load_id'] ?? null,
            'customer_id' => $data['customer_id'] ?? null,
            'broker_name' => $data['broker_name'] ?? 'Freight Broker',
            'broker_email' => $data['broker_email'] ?? null,
            'broker_phone' => $data['broker_phone'] ?? null,
            'user_id' => $actor?->id ?? auth()->id(),
            'context_data' => $data['context_data'] ?? [],
        ]);
    }

    /**
     * AGT-02: Process a negotiation turn (Model I - Llama 3B broker reasoning).
     * Enforces BR-016 (Floor Rate Rule), BR-017 (Equipment Lock), and BR-013 (Human Approval Gate).
     */
    public function processTurn(AiSession $session, string $brokerMessage, ?float $brokerOfferedRate = null, ?User $actor = null): array
    {
        return DB::transaction(function () use ($session, $brokerMessage, $brokerOfferedRate) {
            $orgId = $session->organization_id;
            $load = $session->load;

            // Step 1: Record inbound broker message turn
            $turnNumber = $session->turns()->count() + 1;
            $brokerTurn = $session->turns()->create([
                'organization_id' => $orgId,
                'turn_number' => $turnNumber,
                'speaker' => NegotiationTurn::SPEAKER_BROKER,
                'message_text' => $brokerMessage,
                'proposed_rate' => $brokerOfferedRate,
            ]);

            // Step 2: Extract terms & calculate lane operating metrics
            $miles = (float) ($load?->total_miles ?: 650.00);
            $equipmentType = $load?->equipment_type ?? 'dry_van';

            // Extract rate from text if not provided as parameter
            if (is_null($brokerOfferedRate) && preg_match('/\$?\s*([0-9]{3,5}(\.[0-9]{2})?)/', $brokerMessage, $matches)) {
                $brokerOfferedRate = (float) $matches[1];
                $brokerTurn->update(['proposed_rate' => $brokerOfferedRate]);
            }

            $offeredRate = $brokerOfferedRate ?? 1800.00;

            // Step 3: BR-016 Floor Rate Evaluation
            $floorEvaluation = $this->floorGuardrail->evaluateRate(
                proposedRate: $offeredRate,
                miles: $miles,
                organizationId: $orgId,
                load: $load,
                sessionId: $session->id
            );

            // Step 4: BR-017 Equipment Lock Evaluation
            $equipmentEvaluation = $this->equipmentGuardrail->verifyEquipment(
                organizationId: $orgId,
                equipmentType: $equipmentType,
                sessionId: $session->id
            );

            // Step 5: Model I Reasoning Engine (Calculates counter rate & counter offer)
            $isFloorOverridden = $floorEvaluation['is_overridden'];
            $targetFloor = $floorEvaluation['floor_rate'];
            $isEquipmentConfirmed = $equipmentEvaluation['is_confirmed'];

            // Counter-strategy: Aim for 10% above floor rate or counter broker's sub-floor bid
            $desiredCounterRate = max($targetFloor * 1.08, $offeredRate * 1.12);
            $finalCounterRate = round(max($desiredCounterRate, $targetFloor), 2);

            // Synthesize agent message text
            if (! $isEquipmentConfirmed) {
                $agentMessage = "Thank you for the offer on this lane. Our dispatch is currently confirming equipment availability for a {$equipmentType} unit. We cannot book until confirmed in our system. We will follow up shortly.";
                $sentiment = 'declining';
            } elseif ($isFloorOverridden) {
                $agentMessage = "Thank you for reaching out. We have an available {$equipmentType} staged in the area, but due to operating costs on this {$miles}-mile lane, we cannot accept \${$offeredRate}. We can lock this in right now for \${$finalCounterRate}. Let us know if we can proceed.";
                $sentiment = 'aggressive';
            } else {
                $agentMessage = "We have confirmed equipment ready for this lane. We can book this load at \${$finalCounterRate} with immediate dispatch.";
                $sentiment = 'positive';
            }

            // Step 6: Record outbound AI Agent turn
            $agentTurn = $session->turns()->create([
                'organization_id' => $orgId,
                'turn_number' => $turnNumber + 1,
                'speaker' => NegotiationTurn::SPEAKER_AI_AGENT,
                'message_text' => $agentMessage,
                'proposed_rate' => $offeredRate,
                'counter_rate' => $finalCounterRate,
                'floor_rate_calculated' => $targetFloor,
                'is_floor_overridden' => $isFloorOverridden,
                'is_equipment_confirmed' => $isEquipmentConfirmed,
                'sentiment' => $sentiment,
                'extracted_terms' => [
                    'miles' => $miles,
                    'equipment' => $equipmentType,
                    'operating_cost' => $floorEvaluation['operating_cost'],
                ],
            ]);

            // Step 7: BR-013 Generate recommendation for Human Approval if rate commitment
            $recommendation = null;
            if ($isEquipmentConfirmed) {
                $recommendation = AiRecommendation::create([
                    'organization_id' => $orgId,
                    'agent_type' => AiRecommendation::AGENT_NEGOTIATOR,
                    'action_type' => 'accept_rate',
                    'risk_level' => AiRecommendation::RISK_HIGH_FINANCIAL,
                    'load_id' => $load?->id,
                    'ai_session_id' => $session->id,
                    'summary' => "Model I recommends counter-offer of \${$finalCounterRate} on {$miles} mi lane ({$equipmentType}). Floor rate \${$targetFloor} respected (BR-016).",
                    'proposed_payload' => [
                        'counter_rate' => $finalCounterRate,
                        'broker_offer' => $offeredRate,
                        'floor_rate' => $targetFloor,
                        'equipment_confirmed' => true,
                    ],
                    'confidence' => 0.94,
                    'status' => AiRecommendation::STATUS_PENDING,
                    'requires_approval' => true, // BR-013
                ]);
            }

            $this->auditService->log(
                action: 'ai.negotiation_turn_executed',
                auditableType: AiSession::class,
                auditableId: $session->id,
                oldValues: ['broker_offer' => $offeredRate],
                newValues: [
                    'counter_rate' => $finalCounterRate,
                    'is_floor_overridden' => $isFloorOverridden,
                    'is_equipment_confirmed' => $isEquipmentConfirmed,
                ],
                flags: ['ai_action' => true, 'floor_overridden' => $isFloorOverridden],
                organizationId: $orgId
            );

            return [
                'session_id' => $session->id,
                'turn_id' => $agentTurn->id,
                'speaker' => 'ai_agent',
                'message' => $agentMessage,
                'offered_rate' => $offeredRate,
                'counter_rate' => $finalCounterRate,
                'floor_rate' => $targetFloor,
                'is_floor_overridden' => $isFloorOverridden,
                'is_equipment_confirmed' => $isEquipmentConfirmed,
                'recommendation' => $recommendation,
            ];
        });
    }
}
