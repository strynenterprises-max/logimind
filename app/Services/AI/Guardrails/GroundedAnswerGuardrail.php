<?php

namespace App\Services\AI\Guardrails;

use App\Models\FallbackEvent;

class GroundedAnswerGuardrail
{
    public const FALLBACK_STRING = 'I do not have access to that information in our system at this moment.';

    /**
     * BR-018 & BR-019: Inbound Answers Grounding & Zero Speculation Rule.
     * If no verified TMS record exists or data is null/unverified, return the exact deterministic sentence.
     */
    public function sanitizeResponse(
        ?string $verifiedData,
        ?string $llmResponse,
        string $promptText,
        ?string $organizationId = null,
        ?string $sessionId = null,
        string $category = 'eta_status'
    ): string {
        if (empty($verifiedData) || trim($verifiedData) === '') {
            FallbackEvent::create([
                'organization_id' => $organizationId ?? auth()->user()?->organization_id,
                'ai_session_id' => $sessionId,
                'query_category' => $category,
                'prompt_text' => $promptText,
                'trigger_reason' => 'MISSING_VERIFIED_TMS_RECORD',
                'enforced_fallback_response' => self::FALLBACK_STRING,
            ]);

            return self::FALLBACK_STRING;
        }

        return $llmResponse ?? $verifiedData;
    }
}
