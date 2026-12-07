<?php

namespace App\Http\Controllers;

use App\Models\Load;
use App\Models\TransitException;
use App\Services\AuditService;
use App\Services\LoadStateMachineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransitExceptionController extends Controller
{
    public function __construct(
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * SCR-053: Dispatch Exception & Delay Log.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = TransitException::with(['load.customer', 'load.driver', 'creator', 'resolver'])
            ->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($severity = $request->input('severity')) {
            $query->where('severity', $severity);
        }

        if ($type = $request->input('exception_type')) {
            $query->where('exception_type', $type);
        }

        $exceptions = $query->paginate(15)->withQueryString();

        $metrics = [
            'open_total' => TransitException::whereIn('status', ['open', 'in_progress'])->count(),
            'critical' => TransitException::whereIn('status', ['open', 'in_progress'])->where('severity', 'critical')->count(),
            'high' => TransitException::whereIn('status', ['open', 'in_progress'])->where('severity', 'high')->count(),
            'resolved_today' => TransitException::where('status', 'resolved')->whereDate('resolved_at', today())->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'exceptions' => $exceptions,
                'metrics' => $metrics,
            ]);
        }

        return view('dispatch.exceptions', compact('exceptions', 'metrics'));
    }

    /**
     * EXC-01: Log a new transit exception.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'load_id' => ['required', 'uuid', 'exists:loads,id'],
            'exception_type' => ['required', 'string', 'in:delay,breakdown,weather,traffic,accident,missed_appointment,route_deviation,other'],
            'severity' => ['required', 'string', 'in:low,medium,high,critical'],
            'description' => ['required', 'string', 'max:1000'],
            'estimated_delay_minutes' => ['nullable', 'integer', 'min:0'],
            'update_load_status' => ['boolean'],
        ]);

        $load = Load::findOrFail($validated['load_id']);
        $this->authorizeTenantAccess($load);

        $exception = TransitException::create([
            'organization_id' => $load->organization_id,
            'load_id' => $load->id,
            'exception_type' => $validated['exception_type'],
            'severity' => $validated['severity'],
            'status' => TransitException::STATUS_OPEN,
            'description' => $validated['description'],
            'estimated_delay_minutes' => $validated['estimated_delay_minutes'] ?? 0,
            'created_by' => auth()->id(),
        ]);

        // If requested or critical, transition load status to 'exception'
        if ($request->boolean('update_load_status') && $this->stateMachineService->canTransition($load, Load::STATUS_EXCEPTION)) {
            $this->stateMachineService->transition(
                load: $load,
                targetStatus: Load::STATUS_EXCEPTION,
                actor: auth()->user(),
                reason: "Transit Exception: {$exception->exception_type} - {$exception->description}"
            );
        }

        $this->auditService->log(
            action: 'dispatch.exception_logged',
            auditableType: TransitException::class,
            auditableId: $exception->id,
            oldValues: null,
            newValues: $exception->toArray(),
            flags: ['is_security_alert' => in_array($exception->severity, ['high', 'critical'], true)]
        );

        if ($request->wantsJson()) {
            return response()->json($exception, 201);
        }

        return back()->with('success', "Exception logged for load {$load->load_number}.");
    }

    /**
     * Resolve transit exception and optionally restore load status.
     */
    public function resolve(Request $request, TransitException $exception): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($exception);

        $validated = $request->validate([
            'action_taken' => ['required', 'string', 'max:1000'],
            'restore_load_status' => ['boolean'],
        ]);

        $exception->update([
            'status' => TransitException::STATUS_RESOLVED,
            'action_taken' => $validated['action_taken'],
            'resolved_at' => now(),
            'resolved_by' => auth()->id(),
        ]);

        $load = $exception->load;
        if ($request->boolean('restore_load_status') && $load->status === Load::STATUS_EXCEPTION && $load->previous_status) {
            $this->stateMachineService->transition(
                load: $load,
                targetStatus: $load->previous_status,
                actor: auth()->user(),
                reason: "Exception resolved: {$validated['action_taken']}"
            );
        }

        $this->auditService->log(
            action: 'dispatch.exception_resolved',
            auditableType: TransitException::class,
            auditableId: $exception->id,
            oldValues: ['status' => 'open'],
            newValues: ['status' => 'resolved', 'action_taken' => $validated['action_taken']]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Exception resolved successfully.',
                'exception' => $exception,
            ]);
        }

        return back()->with('success', "Exception for load {$load->load_number} resolved.");
    }

    protected function authorizeTenantAccess($model): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $model->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
