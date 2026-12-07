<?php

namespace App\Services\AI\Guardrails;

use App\Models\GuardrailEvent;
use App\Models\Organization;
use App\Models\Trailer;
use App\Models\Truck;

class EquipmentLockGuardrail
{
    /**
     * BR-017: Equipment Lock Rule.
     * Verifies that available tractor and trailer assets exist in the TMS before accepting or committing to a quote.
     */
    public function verifyEquipment(?string $organizationId = null, string $equipmentType = 'dry_van', ?string $sessionId = null): array
    {
        $availableTruck = Truck::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->where('status', 'available')
            ->first();

        $availableTrailer = Trailer::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
            ->where('status', 'available')
            ->where('trailer_type', $equipmentType)
            ->first();

        // If no specific trailer type found, check any available trailer
        if (! $availableTrailer) {
            $availableTrailer = Trailer::when($organizationId, fn ($q) => $q->where('organization_id', $organizationId))
                ->where('status', 'available')
                ->first();
        }

        $isConfirmed = ($availableTruck !== null && $availableTrailer !== null);

        if (! $isConfirmed) {
            GuardrailEvent::create([
                'organization_id' => $organizationId ?? Organization::first()?->id,
                'ai_session_id' => $sessionId,
                'rule_code' => GuardrailEvent::RULE_EQUIPMENT_LOCK,
                'action_taken' => 'COMMITMENT_BLOCKED',
                'rationale' => "No confirmed available {$equipmentType} tractor/trailer in TMS. Rate acceptance blocked (BR-017).",
                'metadata' => [
                    'equipment_type' => $equipmentType,
                    'has_truck' => $availableTruck !== null,
                    'has_trailer' => $availableTrailer !== null,
                ],
            ]);
        }

        return [
            'is_confirmed' => $isConfirmed,
            'truck' => $availableTruck,
            'trailer' => $availableTrailer,
        ];
    }
}
