<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Load;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected InvoiceNumberService $numberService,
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * PAY-01: Ingest and record received customer payment.
     * Enforces BR-015 (Idempotency check).
     */
    public function recordPayment(array $data, ?User $actor = null): InvoicePayment
    {
        $orgId = $data['organization_id'] ?? auth()->user()?->organization_id;
        $idempotencyKey = $data['idempotency_key'] ?? request()->header('Idempotency-Key');

        // BR-015: Idempotent processing
        if ($idempotencyKey) {
            $existing = InvoicePayment::where('organization_id', $orgId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($data, $orgId, $idempotencyKey, $actor) {
            $paymentNumber = $this->numberService->generatePaymentNumber($orgId);
            $amount = (float) $data['amount'];

            $payment = InvoicePayment::create([
                'organization_id' => $orgId,
                'customer_id' => $data['customer_id'],
                'payment_number' => $paymentNumber,
                'payment_method' => $data['payment_method'] ?? InvoicePayment::METHOD_CHECK,
                'reference_number' => $data['reference_number'] ?? null,
                'amount' => $amount,
                'unallocated_amount' => $amount,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'status' => InvoicePayment::STATUS_RECEIVED,
                'idempotency_key' => $idempotencyKey,
                'notes' => $data['notes'] ?? null,
                'received_by' => $actor?->id ?? auth()->id(),
            ]);

            // Financial transaction audit (BR-010)
            FinancialTransaction::create([
                'organization_id' => $orgId,
                'transaction_type' => FinancialTransaction::TYPE_PAYMENT_RECEIVED,
                'reference_type' => 'payment',
                'reference_id' => $payment->id,
                'amount' => $payment->amount,
                'debit_credit' => 'debit', // Cash debit
                'actor_id' => $actor?->id ?? auth()->id(),
                'metadata' => [
                    'payment_number' => $payment->payment_number,
                    'customer_id' => $payment->customer_id,
                    'method' => $payment->payment_method,
                ],
            ]);

            $this->auditService->log(
                action: 'payment.received',
                auditableType: InvoicePayment::class,
                auditableId: $payment->id,
                oldValues: null,
                newValues: ['payment_number' => $payment->payment_number, 'amount' => $payment->amount],
                flags: ['financial_action' => true],
                organizationId: $orgId
            );

            return $payment;
        });
    }

    /**
     * PAY-02: Allocate received payment against an outstanding invoice.
     * Enforces BR-009 (Allocations cannot exceed payment amount).
     *
     * @throws ValidationException
     */
    public function allocate(
        InvoicePayment $payment,
        Invoice $invoice,
        float $amount,
        ?User $actor = null,
        ?string $notes = null
    ): PaymentAllocation {
        // BR-009: Allocations cannot exceed unallocated payment amount
        $unallocated = (float) $payment->unallocated_amount;
        $amount = round($amount, 2);

        if ($amount <= 0.00) {
            throw ValidationException::withMessages([
                'amount' => ['Allocation amount must be greater than zero.'],
            ])->status(422);
        }

        if ($amount > $unallocated) {
            throw ValidationException::withMessages([
                'amount' => [
                    "Allocation amount [\${$amount}] cannot exceed unallocated payment balance [\${$unallocated}] (BR-009).",
                ],
            ])->status(422);
        }

        $balanceDue = (float) $invoice->balance_due;
        if ($amount > $balanceDue) {
            throw ValidationException::withMessages([
                'amount' => [
                    "Allocation amount [\${$amount}] cannot exceed invoice balance due [\${$balanceDue}].",
                ],
            ])->status(422);
        }

        return DB::transaction(function () use ($payment, $invoice, $amount, $actor, $notes) {
            $allocation = PaymentAllocation::create([
                'organization_id' => $payment->organization_id,
                'payment_id' => $payment->id,
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'allocated_at' => now(),
                'allocated_by' => $actor?->id ?? auth()->id(),
                'notes' => $notes,
            ]);

            // Update invoice balances
            $newPaid = round((float) $invoice->paid_amount + $amount, 2);
            $newBalance = max(0.00, round((float) $invoice->total_amount - $newPaid, 2));

            $invoiceStatus = $newBalance <= 0.00 ? Invoice::STATUS_PAID : Invoice::STATUS_PARTIALLY_PAID;

            $invoice->update([
                'paid_amount' => $newPaid,
                'balance_due' => $newBalance,
                'status' => $invoiceStatus,
            ]);

            // If invoice is fully paid, advance load status to Paid
            if ($invoiceStatus === Invoice::STATUS_PAID && $invoice->load) {
                $load = $invoice->load;
                if ($this->stateMachineService->canTransition($load, Load::STATUS_PAID)) {
                    $this->stateMachineService->transition(
                        load: $load,
                        targetStatus: Load::STATUS_PAID,
                        actor: $actor,
                        reason: "Full payment allocated via {$payment->payment_number}"
                    );
                }
            }

            // Recalculate payment's remaining balance
            $payment->recalculateUnallocated();

            // Financial transaction audit (BR-010)
            FinancialTransaction::create([
                'organization_id' => $payment->organization_id,
                'transaction_type' => FinancialTransaction::TYPE_PAYMENT_ALLOCATED,
                'reference_type' => 'payment',
                'reference_id' => $payment->id,
                'amount' => $amount,
                'debit_credit' => 'credit', // AR credit
                'actor_id' => $actor?->id ?? auth()->id(),
                'metadata' => [
                    'payment_number' => $payment->payment_number,
                    'invoice_number' => $invoice->invoice_number,
                    'invoice_id' => $invoice->id,
                ],
            ]);

            $this->auditService->log(
                action: 'payment.allocated',
                auditableType: PaymentAllocation::class,
                auditableId: $allocation->id,
                oldValues: null,
                newValues: [
                    'payment_number' => $payment->payment_number,
                    'invoice_number' => $invoice->invoice_number,
                    'allocated_amount' => $amount,
                ],
                flags: ['financial_action' => true],
                organizationId: $payment->organization_id
            );

            return $allocation;
        });
    }
}
