<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Load;
use App\Services\InvoicingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoicingService $invoicingService
    ) {}

    /**
     * INV-01 & SCR-060: Invoicing Dashboard.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = Invoice::with(['customer', 'load'])
            ->latest('issue_date');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('load', fn ($lq) => $lq->where('load_number', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->paginate(15)->withQueryString();

        $metrics = [
            'total_billed' => Invoice::whereNotIn('status', [Invoice::STATUS_VOID])->sum('total_amount'),
            'open_balance' => Invoice::whereNotIn('status', [Invoice::STATUS_PAID, Invoice::STATUS_VOID])->sum('balance_due'),
            'paid_total' => Invoice::where('status', Invoice::STATUS_PAID)->sum('paid_amount'),
            'pending_approval' => Invoice::whereIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_PENDING_APPROVAL])->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'invoices' => $invoices,
                'metrics' => $metrics,
            ]);
        }

        return view('invoices.index', compact('invoices', 'metrics'));
    }

    /**
     * Create invoice form.
     */
    public function create(): View
    {
        // Eligible loads: delivered or ready_to_invoice loads without an active invoice
        $eligibleLoads = Load::with('customer')
            ->whereIn('status', [
                Load::STATUS_DELIVERED,
                Load::STATUS_POD_RECEIVED,
                Load::STATUS_POD_VERIFIED,
                Load::STATUS_READY_TO_INVOICE,
            ])
            ->whereDoesntHave('invoices', fn ($q) => $q->where('status', '!=', Invoice::STATUS_VOID))
            ->latest()
            ->get();

        return view('invoices.create', compact('eligibleLoads'));
    }

    /**
     * INV-01: Create draft invoice.
     * Enforces BR-005 & BR-006.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'load_id' => ['required', 'uuid', 'exists:loads,id'],
            'items' => ['nullable', 'array'],
            'items.*.item_type' => ['required_with:items', 'string'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.01'],
            'items.*.rate' => ['required_with:items', 'numeric', 'min:0'],
        ]);

        $load = Load::findOrFail($validated['load_id']);
        $this->authorizeTenantAccess($load);

        try {
            $invoice = $this->invoicingService->createFromLoad(
                load: $load,
                creator: auth()->user(),
                customItems: $validated['items'] ?? []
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
                'message' => 'Invoice created successfully.',
                'invoice' => $invoice->load(['items', 'customer']),
            ], 201);
        }

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_number} generated.");
    }

    /**
     * View invoice.
     */
    public function show(Request $request, Invoice $invoice): View|JsonResponse
    {
        $this->authorizeTenantAccess($invoice);

        $invoice->load(['customer', 'load.stops', 'items', 'allocations.payment', 'approver', 'creator']);

        if ($request->wantsJson()) {
            return response()->json($invoice);
        }

        return view('invoices.show', compact('invoice'));
    }

    /**
     * SCR-061: Invoice Editor & Accessorial Calculator.
     */
    public function edit(Invoice $invoice): View
    {
        $this->authorizeTenantAccess($invoice);

        if ($invoice->isImmutable()) {
            abort(403, 'Approved or sent invoices are immutable (BR-007). Cannot modify.');
        }

        $invoice->load(['items', 'customer', 'load']);

        return view('invoices.edit', compact('invoice'));
    }

    /**
     * Update draft invoice line items (BR-007).
     */
    public function update(Request $request, Invoice $invoice): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($invoice);

        $validated = $request->validate([
            'payment_terms_days' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'string'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $updated = $this->invoicingService->updateDraft($invoice, $validated, auth()->user());
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $e->getMessage()], $e->status);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Invoice updated successfully.',
                'invoice' => $updated,
            ]);
        }

        return redirect()->route('invoices.show', $invoice)->with('success', "Invoice {$invoice->invoice_number} updated.");
    }

    /**
     * INV-02: Approve invoice (Segregation of duties gate).
     */
    public function approve(Request $request, Invoice $invoice): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($invoice);

        try {
            $this->invoicingService->approve($invoice, auth()->user());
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
                'message' => "Invoice {$invoice->invoice_number} approved successfully.",
                'invoice' => $invoice,
            ]);
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} approved.");
    }

    /**
     * INV-03: Mark sent.
     */
    public function send(Request $request, Invoice $invoice): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($invoice);

        try {
            $this->invoicingService->send($invoice, auth()->user());
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $e->getMessage()], $e->status);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Invoice {$invoice->invoice_number} sent.",
                'invoice' => $invoice,
            ]);
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} marked as sent to customer.");
    }

    /**
     * Void invoice.
     */
    public function void(Request $request, Invoice $invoice): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($invoice);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->invoicingService->void($invoice, auth()->user(), $validated['reason']);
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $e->getMessage()], $e->status);
            }

            return back()->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Invoice {$invoice->invoice_number} voided.",
                'invoice' => $invoice,
            ]);
        }

        return redirect()->route('invoices.index')->with('success', "Invoice {$invoice->invoice_number} voided.");
    }

    protected function authorizeTenantAccess(Invoice|Load $model): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $model->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
