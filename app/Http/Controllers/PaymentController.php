<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * SCR-062: Payment Processing & Cash Allocation Screen.
     */
    public function index(Request $request): View|JsonResponse
    {
        $payments = InvoicePayment::with(['customer', 'allocations.invoice'])
            ->latest('payment_date')
            ->paginate(15);

        // Open unpaid invoices available for cash application
        $openInvoices = Invoice::with('customer')
            ->whereIn('status', [Invoice::STATUS_APPROVED, Invoice::STATUS_SENT, Invoice::STATUS_PARTIALLY_PAID])
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->get();

        $customers = Customer::where('status', 'active')->orderBy('name')->get();

        $metrics = [
            'total_received' => InvoicePayment::whereNotIn('status', [InvoicePayment::STATUS_VOID])->sum('amount'),
            'unallocated_cash' => InvoicePayment::whereNotIn('status', [InvoicePayment::STATUS_VOID])->sum('unallocated_amount'),
            'open_ar_balance' => Invoice::whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_VOID])->sum('balance_due'),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'payments' => $payments,
                'open_invoices' => $openInvoices,
                'metrics' => $metrics,
            ]);
        }

        return view('payments.index', compact('payments', 'openInvoices', 'customers', 'metrics'));
    }

    /**
     * PAY-01: Record received customer payment (Check/ACH/Wire).
     * Enforces BR-015 Idempotency.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'in:check,ach,wire,credit_card,factoring,cash'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $payment = $this->paymentService->recordPayment($validated, auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Payment recorded successfully.',
                'payment' => $payment->load('customer'),
            ], 201);
        }

        return redirect()->route('payments.index')->with('success', "Payment {$payment->payment_number} of \${$payment->amount} recorded.");
    }

    /**
     * PAY-02: Allocate received payment against an outstanding invoice.
     * Enforces BR-009 (Allocations cannot exceed payment amount).
     */
    public function allocate(Request $request, InvoicePayment $payment): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($payment);

        $validated = $request->validate([
            'invoice_id' => ['required', 'uuid', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $invoice = Invoice::findOrFail($validated['invoice_id']);
        $this->authorizeTenantAccess($invoice);

        try {
            $allocation = $this->paymentService->allocate(
                payment: $payment,
                invoice: $invoice,
                amount: (float) $validated['amount'],
                actor: auth()->user(),
                notes: $validated['notes'] ?? null
            );
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], $e->status);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Payment allocated successfully.',
                'allocation' => $allocation,
                'payment' => $payment->fresh(),
                'invoice' => $invoice->fresh(),
            ]);
        }

        return redirect()->route('payments.index')->with('success', "Allocated \${$allocation->amount} to invoice {$invoice->invoice_number}.");
    }

    protected function authorizeTenantAccess($model): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $model->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
