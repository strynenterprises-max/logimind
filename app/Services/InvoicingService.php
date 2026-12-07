<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Load;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoicingService
{
    public function __construct(
        protected InvoiceNumberService $numberService,
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * INV-01: Create draft invoice from delivered load.
     * Enforces BR-005 (single active invoice per load) and BR-006 (POD requirement).
     *
     * @throws ValidationException
     */
    public function createFromLoad(Load $load, ?User $creator, array $customItems = []): Invoice
    {
        // BR-005: One active invoice per load (reissue after void)
        $existingActiveInvoice = Invoice::where('organization_id', $load->organization_id)
            ->where('load_id', $load->id)
            ->where('status', '!=', Invoice::STATUS_VOID)
            ->first();

        if ($existingActiveInvoice) {
            throw ValidationException::withMessages([
                'load_id' => [
                    "Active invoice [{$existingActiveInvoice->invoice_number}] already exists for load [{$load->load_number}]. Reissue only after voiding existing invoice (BR-005).",
                ],
            ])->status(409);
        }

        // BR-006: Invoice requires verified POD unless contract exempts it
        $customer = $load->customer;
        $isExempt = $customer?->exempt_pod_requirement ?? false;

        if (! $isExempt && ! $load->is_pod_verified) {
            throw ValidationException::withMessages([
                'load_id' => [
                    "Invoice generation requires verified Proof of Delivery (POD) for load [{$load->load_number}]. Customer [{$customer?->name}] is not exempt (BR-006).",
                ],
            ])->status(422);
        }

        return DB::transaction(function () use ($load, $creator, $customer, $customItems) {
            $invoiceNumber = $this->numberService->generateInvoiceNumber($load->organization_id);
            $paymentTerms = $customer?->payment_terms_days ?? 30;
            $issueDate = now()->toDateString();
            $dueDate = now()->addDays($paymentTerms)->toDateString();

            $invoice = Invoice::create([
                'organization_id' => $load->organization_id,
                'load_id' => $load->id,
                'customer_id' => $load->customer_id,
                'invoice_number' => $invoiceNumber,
                'status' => Invoice::STATUS_DRAFT,
                'subtotal' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 0.00,
                'balance_due' => 0.00,
                'paid_amount' => 0.00,
                'payment_terms_days' => $paymentTerms,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'created_by' => $creator?->id,
            ]);

            // Add line items: either custom or auto-extracted from load rate terms
            if (! empty($customItems)) {
                foreach ($customItems as $item) {
                    $qty = (float) ($item['quantity'] ?? 1.00);
                    $rate = (float) ($item['rate'] ?? 0.00);
                    $amount = round($qty * $rate, 2);

                    $invoice->items()->create([
                        'organization_id' => $load->organization_id,
                        'item_type' => $item['item_type'] ?? InvoiceItem::TYPE_BASE_FREIGHT,
                        'description' => $item['description'] ?? 'Freight Charge',
                        'quantity' => $qty,
                        'rate' => $rate,
                        'amount' => $amount,
                    ]);
                }
            } else {
                // Auto-generate items from load rates
                if ((float) $load->base_rate > 0) {
                    $invoice->items()->create([
                        'organization_id' => $load->organization_id,
                        'item_type' => InvoiceItem::TYPE_BASE_FREIGHT,
                        'description' => "Linehaul Freight ({$load->total_miles} mi)",
                        'quantity' => 1.00,
                        'rate' => (float) $load->base_rate,
                        'amount' => (float) $load->base_rate,
                    ]);
                }

                if ((float) $load->fuel_surcharge > 0) {
                    $invoice->items()->create([
                        'organization_id' => $load->organization_id,
                        'item_type' => InvoiceItem::TYPE_FUEL_SURCHARGE,
                        'description' => 'Fuel Surcharge (FSC)',
                        'quantity' => 1.00,
                        'rate' => (float) $load->fuel_surcharge,
                        'amount' => (float) $load->fuel_surcharge,
                    ]);
                }

                if ((float) $load->accessorial_rate > 0) {
                    $invoice->items()->create([
                        'organization_id' => $load->organization_id,
                        'item_type' => InvoiceItem::TYPE_OTHER,
                        'description' => 'Accessorial Charges (Lumper/Detention)',
                        'quantity' => 1.00,
                        'rate' => (float) $load->accessorial_rate,
                        'amount' => (float) $load->accessorial_rate,
                    ]);
                }
            }

            // Recalculate totals
            $invoice->recalculateTotals();

            // Advance load state machine if ready
            if ($load->status === Load::STATUS_READY_TO_INVOICE || $this->stateMachineService->canTransition($load, Load::STATUS_INVOICED)) {
                $this->stateMachineService->transition(
                    load: $load,
                    targetStatus: Load::STATUS_INVOICED,
                    actor: $creator,
                    reason: "Invoiced under {$invoice->invoice_number}"
                );
            }

            // Financial transaction audit (BR-010)
            FinancialTransaction::create([
                'organization_id' => $load->organization_id,
                'transaction_type' => FinancialTransaction::TYPE_INVOICE_CREATED,
                'reference_type' => 'invoice',
                'reference_id' => $invoice->id,
                'amount' => $invoice->total_amount,
                'debit_credit' => 'debit', // AR debit
                'actor_id' => $creator?->id,
                'metadata' => [
                    'invoice_number' => $invoice->invoice_number,
                    'load_number' => $load->load_number,
                    'customer_id' => $load->customer_id,
                ],
            ]);

            $this->auditService->log(
                action: 'invoice.created',
                auditableType: Invoice::class,
                auditableId: $invoice->id,
                oldValues: null,
                newValues: [
                    'invoice_number' => $invoice->invoice_number,
                    'load_id' => $load->id,
                    'total_amount' => $invoice->total_amount,
                ],
                flags: ['financial_action' => true],
                organizationId: $load->organization_id
            );

            return $invoice;
        });
    }

    /**
     * INV-02: Approve invoice with segregation of duties enforcement.
     *
     * @throws ValidationException
     */
    public function approve(Invoice $invoice, User $approver): Invoice
    {
        if ($invoice->status === Invoice::STATUS_APPROVED) {
            return $invoice;
        }

        if ($invoice->isVoid()) {
            throw ValidationException::withMessages([
                'status' => ['Cannot approve a voided invoice.'],
            ])->status(422);
        }

        // Segregation of duties rule: creator cannot self-approve if above threshold
        $threshold = $invoice->organization->settings->invoice_approval_threshold ?? 5000.00;

        if ($invoice->created_by === $approver->id && (float) $invoice->total_amount >= (float) $threshold) {
            throw ValidationException::withMessages([
                'approval' => [
                    "Segregation of duties policy: invoices exceeding \${$threshold} require a separate approver. Creator [{$approver->name}] cannot self-approve.",
                ],
            ])->status(403);
        }

        $invoice->update([
            'status' => Invoice::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $approver->id,
        ]);

        // Financial audit (BR-010)
        FinancialTransaction::create([
            'organization_id' => $invoice->organization_id,
            'transaction_type' => FinancialTransaction::TYPE_INVOICE_APPROVED,
            'reference_type' => 'invoice',
            'reference_id' => $invoice->id,
            'amount' => $invoice->total_amount,
            'debit_credit' => 'debit',
            'actor_id' => $approver->id,
            'metadata' => ['invoice_number' => $invoice->invoice_number],
        ]);

        $this->auditService->log(
            action: 'invoice.approved',
            auditableType: Invoice::class,
            auditableId: $invoice->id,
            oldValues: ['status' => Invoice::STATUS_DRAFT],
            newValues: ['status' => Invoice::STATUS_APPROVED, 'approved_by' => $approver->id],
            flags: ['financial_action' => true],
            organizationId: $invoice->organization_id
        );

        return $invoice;
    }

    /**
     * INV-03: Send invoice to customer.
     */
    public function send(Invoice $invoice, ?User $actor = null): Invoice
    {
        if ($invoice->isVoid()) {
            throw ValidationException::withMessages([
                'status' => ['Cannot send a voided invoice.'],
            ])->status(422);
        }

        $oldStatus = $invoice->status;
        $invoice->update([
            'status' => Invoice::STATUS_SENT,
            'sent_at' => now(),
        ]);

        $this->auditService->log(
            action: 'invoice.sent',
            auditableType: Invoice::class,
            auditableId: $invoice->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => Invoice::STATUS_SENT, 'sent_at' => now()],
            flags: ['financial_action' => true],
            organizationId: $invoice->organization_id
        );

        return $invoice;
    }

    /**
     * Void an invoice (BR-005: Allows reissue of load invoice after void).
     *
     * @throws ValidationException
     */
    public function void(Invoice $invoice, User $actor, string $reason): Invoice
    {
        if ($invoice->isPaid()) {
            throw ValidationException::withMessages([
                'status' => ['Cannot void a paid invoice. Please unallocate or reverse payment first.'],
            ])->status(422);
        }

        $oldStatus = $invoice->status;

        DB::transaction(function () use ($invoice, $actor, $reason, $oldStatus) {
            $invoice->update([
                'status' => Invoice::STATUS_VOID,
                'voided_at' => now(),
                'voided_by' => $actor->id,
                'void_reason' => $reason,
                'balance_due' => 0.00,
            ]);

            // Financial transaction audit (BR-010)
            FinancialTransaction::create([
                'organization_id' => $invoice->organization_id,
                'transaction_type' => FinancialTransaction::TYPE_INVOICE_VOIDED,
                'reference_type' => 'invoice',
                'reference_id' => $invoice->id,
                'amount' => $invoice->total_amount,
                'debit_credit' => 'credit', // Reverse AR debit
                'actor_id' => $actor->id,
                'metadata' => [
                    'invoice_number' => $invoice->invoice_number,
                    'reason' => $reason,
                ],
            ]);

            $this->auditService->log(
                action: 'invoice.voided',
                auditableType: Invoice::class,
                auditableId: $invoice->id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => Invoice::STATUS_VOID, 'reason' => $reason],
                flags: ['financial_action' => true],
                organizationId: $invoice->organization_id
            );
        });

        return $invoice;
    }

    /**
     * Update draft invoice line items (Enforces BR-007).
     *
     * @throws ValidationException
     */
    public function updateDraft(Invoice $invoice, array $data, ?User $actor = null): Invoice
    {
        // BR-007: Approved invoices are immutable; use credit/debit memo
        if ($invoice->isImmutable()) {
            throw ValidationException::withMessages([
                'invoice' => [
                    "Approved or sent invoices are immutable (BR-007). Cannot modify [{$invoice->invoice_number}] in status [{$invoice->status}]. Issue a credit/debit adjustment or void the invoice.",
                ],
            ])->status(403);
        }

        return DB::transaction(function () use ($invoice, $data) {
            if (isset($data['payment_terms_days'])) {
                $invoice->payment_terms_days = (int) $data['payment_terms_days'];
                $invoice->due_date = $invoice->issue_date->copy()->addDays($invoice->payment_terms_days);
            }

            if (isset($data['notes'])) {
                $invoice->notes = $data['notes'];
            }

            $invoice->save();

            // If line items supplied, replace them
            if (isset($data['items']) && is_array($data['items'])) {
                $invoice->items()->delete();
                foreach ($data['items'] as $item) {
                    $qty = (float) ($item['quantity'] ?? 1.00);
                    $rate = (float) ($item['rate'] ?? 0.00);
                    $amount = round($qty * $rate, 2);

                    $invoice->items()->create([
                        'organization_id' => $invoice->organization_id,
                        'item_type' => $item['item_type'] ?? InvoiceItem::TYPE_BASE_FREIGHT,
                        'description' => $item['description'] ?? 'Freight Charge',
                        'quantity' => $qty,
                        'rate' => $rate,
                        'amount' => $amount,
                    ]);
                }

                $invoice->recalculateTotals();
            }

            $this->auditService->log(
                action: 'invoice.updated',
                auditableType: Invoice::class,
                auditableId: $invoice->id,
                oldValues: null,
                newValues: ['total_amount' => $invoice->total_amount],
                flags: ['financial_action' => true],
                organizationId: $invoice->organization_id
            );

            return $invoice;
        });
    }
}
