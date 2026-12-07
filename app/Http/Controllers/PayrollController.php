<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Services\PayrollSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(
        protected PayrollSettlementService $payrollService
    ) {}

    /**
     * SCR-070: Driver Settlement Payroll Workbench.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = DriverSettlement::with(['driver', 'items', 'deductions'])
            ->latest('pay_period_end');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($driverId = $request->input('driver_id')) {
            $query->where('driver_id', $driverId);
        }

        $settlements = $query->paginate(15)->withQueryString();

        $drivers = Driver::where('status', 'active')->orderBy('first_name')->get();

        $metrics = [
            'total_settled_ytd' => DriverSettlement::where('status', DriverSettlement::STATUS_PAID)->sum('net_pay'),
            'pending_approval' => DriverSettlement::whereIn('status', [DriverSettlement::STATUS_DRAFT, DriverSettlement::STATUS_PENDING_APPROVAL])->count(),
            'approved_unpaid' => DriverSettlement::where('status', DriverSettlement::STATUS_APPROVED)->sum('net_pay'),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'settlements' => $settlements,
                'metrics' => $metrics,
            ]);
        }

        return view('payroll.index', compact('settlements', 'drivers', 'metrics'));
    }

    /**
     * Create settlement form.
     */
    public function create(): View
    {
        $drivers = Driver::where('status', 'active')->orderBy('first_name')->get();

        return view('payroll.create', compact('drivers'));
    }

    /**
     * PRL-01: Generate driver payroll settlement statement.
     * Enforces BR-008 (One settlement per driver and period).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'uuid', 'exists:drivers,id'],
            'pay_period_start' => ['required', 'date'],
            'pay_period_end' => ['required', 'date', 'after_or_equal:pay_period_start'],
            'deductions' => ['nullable', 'array'],
            'deductions.*.deduction_type' => ['required_with:deductions', 'string'],
            'deductions.*.description' => ['required_with:deductions', 'string', 'max:255'],
            'deductions.*.amount' => ['required_with:deductions', 'numeric', 'min:0'],
            'deductions.*.reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        $driver = Driver::findOrFail($validated['driver_id']);
        $this->authorizeTenantAccess($driver);

        try {
            $settlement = $this->payrollService->generate(
                driver: $driver,
                periodStart: $validated['pay_period_start'],
                periodEnd: $validated['pay_period_end'],
                actor: auth()->user(),
                deductions: $validated['deductions'] ?? []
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
                'message' => 'Settlement statement generated successfully.',
                'settlement' => $settlement->load(['items', 'deductions', 'driver']),
            ], 201);
        }

        return redirect()->route('payroll.show', $settlement)->with('success', "Settlement {$settlement->settlement_number} generated for {$driver->full_name}.");
    }

    /**
     * View settlement statement.
     */
    public function show(Request $request, DriverSettlement $settlement): View|JsonResponse
    {
        $this->authorizeTenantAccess($settlement);

        $settlement->load(['driver', 'items.load', 'deductions', 'approver', 'creator']);

        if ($request->wantsJson()) {
            return response()->json($settlement);
        }

        return view('payroll.show', compact('settlement'));
    }

    /**
     * Approve driver settlement.
     */
    public function approve(Request $request, DriverSettlement $settlement): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($settlement);

        $this->payrollService->approve($settlement, auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Settlement {$settlement->settlement_number} approved.",
                'settlement' => $settlement,
            ]);
        }

        return back()->with('success', "Settlement {$settlement->settlement_number} approved.");
    }

    /**
     * PRL-02: Finalize settlement as paid.
     */
    public function finalize(Request $request, DriverSettlement $settlement): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($settlement);

        $validated = $request->validate([
            'payment_reference' => ['required', 'string', 'max:100'],
        ]);

        $this->payrollService->finalizePayment($settlement, $validated['payment_reference'], auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Settlement {$settlement->settlement_number} finalized as paid.",
                'settlement' => $settlement,
            ]);
        }

        return back()->with('success', "Settlement {$settlement->settlement_number} marked as paid.");
    }

    protected function authorizeTenantAccess($model): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $model->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
