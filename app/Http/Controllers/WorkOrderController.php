<?php

namespace App\Http\Controllers;

use App\Models\Trailer;
use App\Models\Truck;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\MaintenanceAndSafetyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function __construct(
        protected MaintenanceAndSafetyService $maintenanceService
    ) {}

    /**
     * MNT-01 & SCR-081: Work Order Management Screen.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = WorkOrder::with(['truck', 'trailer', 'mechanic', 'creator'])
            ->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('work_order_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('truck', fn ($tq) => $tq->where('unit_number', 'like', "%{$search}%"));
            });
        }

        $workOrders = $query->paginate(15)->withQueryString();

        $metrics = [
            'total_open' => WorkOrder::whereIn('status', [WorkOrder::STATUS_OPEN, WorkOrder::STATUS_IN_PROGRESS, WorkOrder::STATUS_WAITING_FOR_PARTS])->count(),
            'critical_priority' => WorkOrder::whereIn('status', [WorkOrder::STATUS_OPEN, WorkOrder::STATUS_IN_PROGRESS])->where('priority', WorkOrder::PRIORITY_CRITICAL)->count(),
            'completed_month' => WorkOrder::where('status', WorkOrder::STATUS_COMPLETED)->whereMonth('completed_at', now()->month)->count(),
            'total_cost_ytd' => WorkOrder::where('status', WorkOrder::STATUS_COMPLETED)->sum('total_cost'),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'work_orders' => $workOrders,
                'metrics' => $metrics,
            ]);
        }

        return view('maintenance.work-orders.index', compact('workOrders', 'metrics'));
    }

    /**
     * Create work order form.
     */
    public function create(): View
    {
        $trucks = Truck::orderBy('unit_number')->get();
        $trailers = Trailer::orderBy('unit_number')->get();
        $mechanics = User::orderBy('name')->get();

        return view('maintenance.work-orders.create', compact('trucks', 'trailers', 'mechanics'));
    }

    /**
     * MNT-01: Store new work order.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'trailer_id' => ['nullable', 'uuid', 'exists:trailers,id'],
            'priority' => ['required', 'string', 'in:low,medium,high,critical'],
            'maintenance_type' => ['required', 'string', 'in:preventative,repair,breakdown,inspection,tire'],
            'description' => ['required', 'string', 'max:1000'],
            'vendor_or_shop_name' => ['nullable', 'string', 'max:255'],
            'scheduled_date' => ['nullable', 'date'],
            'assigned_mechanic_id' => ['nullable', 'uuid', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.item_type' => ['required_with:items', 'string', 'in:part,labor,misc'],
            'items.*.description' => ['required_with:items', 'string', 'max:255'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.01'],
            'items.*.unit_cost' => ['required_with:items', 'numeric', 'min:0'],
        ]);

        $workOrder = $this->maintenanceService->createWorkOrder($validated, auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Work order created successfully.',
                'work_order' => $workOrder->load(['truck', 'items']),
            ], 201);
        }

        return redirect()->route('maintenance.work_orders.show', $workOrder)->with('success', "Work Order {$workOrder->work_order_number} created.");
    }

    /**
     * View work order.
     */
    public function show(Request $request, WorkOrder $workOrder): View|JsonResponse
    {
        $this->authorizeTenantAccess($workOrder);

        $workOrder->load(['truck', 'trailer', 'mechanic', 'completer', 'creator', 'items', 'defects']);

        if ($request->wantsJson()) {
            return response()->json($workOrder);
        }

        return view('maintenance.work-orders.show', compact('workOrder'));
    }

    /**
     * Edit work order form.
     */
    public function edit(WorkOrder $workOrder): View
    {
        $this->authorizeTenantAccess($workOrder);

        if ($workOrder->isCompleted()) {
            abort(422, 'Cannot edit completed work order.');
        }

        $trucks = Truck::orderBy('unit_number')->get();
        $trailers = Trailer::orderBy('unit_number')->get();
        $mechanics = User::orderBy('name')->get();

        return view('maintenance.work-orders.edit', compact('workOrder', 'trucks', 'trailers', 'mechanics'));
    }

    /**
     * Update work order.
     */
    public function update(Request $request, WorkOrder $workOrder): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($workOrder);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:open,in_progress,waiting_for_parts,completed,cancelled'],
            'priority' => ['required', 'string', 'in:low,medium,high,critical'],
            'maintenance_type' => ['required', 'string', 'in:preventative,repair,breakdown,inspection,tire'],
            'description' => ['required', 'string', 'max:1000'],
            'vendor_or_shop_name' => ['nullable', 'string', 'max:255'],
            'assigned_mechanic_id' => ['nullable', 'uuid', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $workOrder->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Work order updated successfully.',
                'work_order' => $workOrder,
            ]);
        }

        return redirect()->route('maintenance.work_orders.show', $workOrder)->with('success', "Work Order {$workOrder->work_order_number} updated.");
    }

    /**
     * MNT-02: Complete work order.
     */
    public function complete(Request $request, WorkOrder $workOrder): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($workOrder);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $completed = $this->maintenanceService->completeWorkOrder($workOrder, auth()->user(), $validated['notes'] ?? null);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Work order {$completed->work_order_number} completed successfully.",
                'work_order' => $completed,
            ]);
        }

        return back()->with('success', "Work Order {$completed->work_order_number} marked as completed.");
    }

    /**
     * Add line item to work order.
     */
    public function addItem(Request $request, WorkOrder $workOrder): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($workOrder);

        $validated = $request->validate([
            'item_type' => ['required', 'string', 'in:part,labor,misc'],
            'part_number' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $qty = (float) $validated['quantity'];
        $unit = (float) $validated['unit_cost'];
        $total = round($qty * $unit, 2);

        $item = $workOrder->items()->create([
            'organization_id' => $workOrder->organization_id,
            'item_type' => $validated['item_type'],
            'part_number' => $validated['part_number'] ?? null,
            'description' => $validated['description'],
            'quantity' => $qty,
            'unit_cost' => $unit,
            'total_cost' => $total,
        ]);

        $workOrder->recalculateCosts();

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Line item added successfully.',
                'item' => $item,
                'total_cost' => $workOrder->total_cost,
            ], 201);
        }

        return back()->with('success', 'Line item added to work order.');
    }

    protected function authorizeTenantAccess(WorkOrder $workOrder): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $workOrder->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
