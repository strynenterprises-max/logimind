<?php

namespace App\Services;

use App\Models\Load;
use App\Models\LoadStatusHistory;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class LoadStateMachineService
{
    /**
     * Map of allowed forward and backward transitions.
     *
     * @var array<string, array<string>>
     */
    protected array $transitionMatrix = [
        Load::STATUS_DRAFT => [
            Load::STATUS_QUOTED,
            Load::STATUS_BOOKED,
            Load::STATUS_CANCELLED,
        ],
        Load::STATUS_QUOTED => [
            Load::STATUS_BOOKED,
            Load::STATUS_CANCELLED,
        ],
        Load::STATUS_BOOKED => [
            Load::STATUS_PLANNED,
            Load::STATUS_CANCELLED,
        ],
        Load::STATUS_PLANNED => [
            Load::STATUS_ASSIGNED,
            Load::STATUS_CANCELLED,
        ],
        Load::STATUS_ASSIGNED => [
            Load::STATUS_DISPATCHED,
            Load::STATUS_PLANNED, // Revert assignment
            Load::STATUS_CANCELLED,
        ],
        Load::STATUS_DISPATCHED => [
            Load::STATUS_EN_ROUTE_TO_PICKUP,
            Load::STATUS_PLANNED, // Revert dispatch
            Load::STATUS_CANCELLED,
        ],
        Load::STATUS_EN_ROUTE_TO_PICKUP => [
            Load::STATUS_AT_PICKUP,
            Load::STATUS_EXCEPTION,
        ],
        Load::STATUS_AT_PICKUP => [
            Load::STATUS_LOADED,
            Load::STATUS_EXCEPTION,
        ],
        Load::STATUS_LOADED => [
            Load::STATUS_IN_TRANSIT,
            Load::STATUS_EXCEPTION,
        ],
        Load::STATUS_IN_TRANSIT => [
            Load::STATUS_AT_DELIVERY,
            Load::STATUS_EXCEPTION,
        ],
        Load::STATUS_AT_DELIVERY => [
            Load::STATUS_DELIVERED,
            Load::STATUS_EXCEPTION,
        ],
        Load::STATUS_DELIVERED => [
            Load::STATUS_POD_PENDING,
            Load::STATUS_POD_RECEIVED,
        ],
        Load::STATUS_POD_PENDING => [
            Load::STATUS_POD_RECEIVED,
        ],
        Load::STATUS_POD_RECEIVED => [
            Load::STATUS_POD_VERIFIED,
        ],
        Load::STATUS_POD_VERIFIED => [
            Load::STATUS_READY_TO_INVOICE,
        ],
        Load::STATUS_READY_TO_INVOICE => [
            Load::STATUS_INVOICED,
        ],
        Load::STATUS_INVOICED => [
            Load::STATUS_PAID,
        ],
        Load::STATUS_PAID => [], // Terminal state
        Load::STATUS_CANCELLED => [], // Terminal state
        Load::STATUS_EXCEPTION => [
            Load::STATUS_CANCELLED,
        ],
    ];

    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Get allowed target statuses for a load.
     *
     * @return array<string>
     */
    public function getAllowedTransitions(Load $load): array
    {
        $current = $load->status;

        // If in exception, it can return to previous status or be cancelled
        if ($current === Load::STATUS_EXCEPTION) {
            $allowed = [Load::STATUS_CANCELLED];
            if ($load->previous_status && $load->previous_status !== Load::STATUS_EXCEPTION) {
                $allowed[] = $load->previous_status;
            }

            return $allowed;
        }

        return $this->transitionMatrix[$current] ?? [];
    }

    /**
     * Validate whether a transition is allowed.
     */
    public function canTransition(Load $load, string $targetStatus): bool
    {
        $allowed = $this->getAllowedTransitions($load);

        return in_array($targetStatus, $allowed, true);
    }

    /**
     * Execute status transition on a load.
     *
     * @throws ValidationException
     */
    public function transition(
        Load $load,
        string $targetStatus,
        ?User $actor = null,
        ?string $reason = null,
        ?float $latitude = null,
        ?float $longitude = null,
        ?array $metadata = null
    ): Load {
        $fromStatus = $load->status;

        if (! $this->canTransition($load, $targetStatus)) {
            $allowed = $this->getAllowedTransitions($load);

            throw ValidationException::withMessages([
                'status' => [
                    "Invalid load status transition from '{$fromStatus}' to '{$targetStatus}'. Allowed transitions: ".implode(', ', $allowed),
                ],
            ])->status(422);
        }

        // Store previous status if moving to exception
        if ($targetStatus === Load::STATUS_EXCEPTION) {
            $load->previous_status = $fromStatus;
        } elseif ($fromStatus === Load::STATUS_EXCEPTION) {
            $load->previous_status = null;
        }

        // Automatic business rules on status transition
        if ($targetStatus === Load::STATUS_POD_VERIFIED) {
            $load->is_pod_verified = true;
        }

        $load->status = $targetStatus;
        $load->save();

        // Record history
        LoadStatusHistory::create([
            'organization_id' => $load->organization_id,
            'load_id' => $load->id,
            'actor_id' => $actor?->id,
            'from_status' => $fromStatus,
            'to_status' => $targetStatus,
            'reason' => $reason,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);

        // Audit log
        $this->auditService->log(
            action: 'load.status_changed',
            auditableType: Load::class,
            auditableId: $load->id,
            oldValues: ['status' => $fromStatus],
            newValues: ['status' => $targetStatus, 'reason' => $reason],
            flags: ['status_transition' => true],
            organizationId: $load->organization_id
        );

        return $load;
    }
}
