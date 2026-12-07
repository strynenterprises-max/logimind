<?php

namespace App\Services;

use App\Models\AutomationLog;
use App\Models\AutomationRule;
use App\Models\Load;
use App\Models\Truck;
use Illuminate\Support\Facades\DB;

class EnterpriseAutomationEngine
{
    public function __construct(
        protected InvoicingService $invoicingService,
        protected WebhookService $webhookService,
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * AUT-01: Evaluate active automation rules for a domain event and execute matching actions.
     */
    public function evaluateAndExecute(string $organizationId, string $triggerEvent, array $payload = []): array
    {
        $startTime = microtime(true);

        $rules = AutomationRule::where('organization_id', $organizationId)
            ->where('trigger_event', $triggerEvent)
            ->where('is_active', true)
            ->get();

        $executionResults = [];

        foreach ($rules as $rule) {
            $ruleStartTime = microtime(true);

            // Step 1: Check conditions
            if (! $this->matchesConditions($rule->conditions ?? [], $payload)) {
                AutomationLog::create([
                    'organization_id' => $organizationId,
                    'automation_rule_id' => $rule->id,
                    'trigger_event' => $triggerEvent,
                    'trigger_payload' => $payload,
                    'execution_status' => AutomationLog::STATUS_SKIPPED,
                    'action_results' => ['reason' => 'Conditions not met'],
                    'execution_time_ms' => (int) round((microtime(true) - $ruleStartTime) * 1000),
                ]);

                $executionResults[] = [
                    'rule_id' => $rule->id,
                    'rule_name' => $rule->name,
                    'status' => 'skipped',
                ];

                continue;
            }

            // Step 2: Execute actions
            $actionOutputs = [];
            $hasError = false;
            $errorMessage = null;

            try {
                DB::transaction(function () use ($rule, $payload, &$actionOutputs) {
                    foreach ($rule->actions as $action) {
                        $actionType = $action['action_type'] ?? '';
                        $actionPayload = $action['payload'] ?? [];

                        $actionOutputs[] = $this->executeAction($rule->organization_id, $actionType, $actionPayload, $payload);
                    }

                    $rule->increment('execution_count');
                    $rule->update(['last_triggered_at' => now()]);
                });
            } catch (\Exception $e) {
                $hasError = true;
                $errorMessage = $e->getMessage();
            }

            $elapsedMs = (int) round((microtime(true) - $ruleStartTime) * 1000);

            AutomationLog::create([
                'organization_id' => $organizationId,
                'automation_rule_id' => $rule->id,
                'trigger_event' => $triggerEvent,
                'trigger_payload' => $payload,
                'execution_status' => $hasError ? AutomationLog::STATUS_FAILED : AutomationLog::STATUS_SUCCESS,
                'action_results' => $actionOutputs,
                'error_message' => $errorMessage,
                'execution_time_ms' => $elapsedMs,
            ]);

            $executionResults[] = [
                'rule_id' => $rule->id,
                'rule_name' => $rule->name,
                'status' => $hasError ? 'failed' : 'executed',
                'actions_count' => count($actionOutputs),
                'error' => $errorMessage,
            ];
        }

        return [
            'trigger_event' => $triggerEvent,
            'rules_evaluated' => $rules->count(),
            'results' => $executionResults,
            'total_time_ms' => (int) round((microtime(true) - $startTime) * 1000),
        ];
    }

    /**
     * Check if payload satisfies all rule conditions.
     */
    protected function matchesConditions(array $conditions, array $payload): bool
    {
        if (empty($conditions)) {
            return true;
        }

        foreach ($conditions as $cond) {
            $field = $cond['field'] ?? '';
            $operator = $cond['operator'] ?? '=';
            $expectedValue = $cond['value'] ?? null;

            $actualValue = data_get($payload, $field);

            if (! $this->compareValues($actualValue, $operator, $expectedValue)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compare field value against expected value.
     */
    protected function compareValues(mixed $actual, string $operator, mixed $expected): bool
    {
        return match ($operator) {
            '=' => $actual == $expected,
            '!=', '<>' => $actual != $expected,
            '>' => (float) $actual > (float) $expected,
            '>=' => (float) $actual >= (float) $expected,
            '<' => (float) $actual < (float) $expected,
            '<=' => (float) $actual <= (float) $expected,
            'contains' => is_string($actual) && str_contains(strtolower($actual), strtolower((string) $expected)),
            'in' => is_array($expected) && in_array($actual, $expected, true),
            default => false,
        };
    }

    /**
     * Execute a specific automation action.
     */
    protected function executeAction(string $organizationId, string $actionType, array $actionPayload, array $triggerPayload): array
    {
        return match ($actionType) {
            'auto_generate_invoice' => $this->actionAutoGenerateInvoice($organizationId, $actionPayload, $triggerPayload),
            'send_webhook' => $this->actionSendWebhook($organizationId, $actionPayload, $triggerPayload),
            'update_load_status' => $this->actionUpdateLoadStatus($organizationId, $actionPayload, $triggerPayload),
            'flag_equipment_maintenance' => $this->actionFlagEquipmentMaintenance($organizationId, $actionPayload, $triggerPayload),
            default => [
                'action_type' => $actionType,
                'status' => 'unrecognized_action',
            ],
        };
    }

    protected function actionAutoGenerateInvoice(string $organizationId, array $actionPayload, array $triggerPayload): array
    {
        $loadId = $actionPayload['load_id'] ?? $triggerPayload['load_id'] ?? null;

        if (! $loadId) {
            return ['action' => 'auto_generate_invoice', 'status' => 'missing_load_id'];
        }

        $load = Load::find($loadId);
        if (! $load) {
            return ['action' => 'auto_generate_invoice', 'status' => 'load_not_found'];
        }

        try {
            $invoice = $this->invoicingService->createFromLoad($load, null);

            return [
                'action' => 'auto_generate_invoice',
                'status' => 'success',
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
            ];
        } catch (\Exception $e) {
            return [
                'action' => 'auto_generate_invoice',
                'status' => 'failed',
                'reason' => $e->getMessage(),
            ];
        }
    }

    protected function actionSendWebhook(string $organizationId, array $actionPayload, array $triggerPayload): array
    {
        $eventType = $actionPayload['event_type'] ?? 'automation.triggered';
        $deliveries = $this->webhookService->dispatchEvent($organizationId, $eventType, array_merge($triggerPayload, $actionPayload));

        return [
            'action' => 'send_webhook',
            'status' => 'success',
            'deliveries_count' => count($deliveries),
        ];
    }

    protected function actionUpdateLoadStatus(string $organizationId, array $actionPayload, array $triggerPayload): array
    {
        $loadId = $actionPayload['load_id'] ?? $triggerPayload['load_id'] ?? null;
        $targetStatus = $actionPayload['target_status'] ?? null;

        if (! $loadId || ! $targetStatus) {
            return ['action' => 'update_load_status', 'status' => 'missing_parameters'];
        }

        $load = Load::find($loadId);
        if (! $load) {
            return ['action' => 'update_load_status', 'status' => 'load_not_found'];
        }

        if ($this->stateMachineService->canTransition($load, $targetStatus)) {
            $this->stateMachineService->transition($load, $targetStatus, null, 'Automation Rule Engine Action');

            return [
                'action' => 'update_load_status',
                'status' => 'success',
                'new_status' => $targetStatus,
            ];
        }

        return [
            'action' => 'update_load_status',
            'status' => 'transition_forbidden',
        ];
    }

    protected function actionFlagEquipmentMaintenance(string $organizationId, array $actionPayload, array $triggerPayload): array
    {
        $truckId = $actionPayload['truck_id'] ?? $triggerPayload['truck_id'] ?? null;

        if ($truckId) {
            Truck::where('id', $truckId)->update(['status' => 'in_maintenance']);

            return ['action' => 'flag_equipment_maintenance', 'status' => 'success', 'truck_id' => $truckId];
        }

        return ['action' => 'flag_equipment_maintenance', 'status' => 'missing_truck_id'];
    }
}
