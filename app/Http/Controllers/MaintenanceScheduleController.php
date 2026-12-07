<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceSchedule;
use App\Models\Trailer;
use App\Models\Truck;
use App\Services\MaintenanceAndSafetyService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceScheduleController extends Controller
{
    public function __construct(
        protected MaintenanceAndSafetyService $maintenanceService
    ) {}

    /**
     * SCR-080: Fleet Maintenance Schedule & Service Due Alerts.
     */
    public function index(Request $request): View|JsonResponse
    {
        $orgId = auth()->user()->organization_id;

        // Auto-run overdue scanner (BR-014)
        $this->maintenanceService->checkAndFlagOverdueSchedules($orgId);

        $query = MaintenanceSchedule::with(['truck', 'trailer'])
            ->latest('next_service_date');

        if ($request->boolean('overdue_only')) {
            $query->where('is_overdue', true);
        }

        $schedules = $query->paginate(15)->withQueryString();

        $trucks = Truck::orderBy('unit_number')->get();
        $trailers = Trailer::orderBy('unit_number')->get();

        $metrics = [
            'total_schedules' => MaintenanceSchedule::where('status', 'active')->count(),
            'overdue_count' => MaintenanceSchedule::where('is_overdue', true)->count(),
            'due_this_month' => MaintenanceSchedule::whereBetween('next_service_date', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'schedules' => $schedules,
                'metrics' => $metrics,
            ]);
        }

        return view('maintenance.schedules.index', compact('schedules', 'trucks', 'trailers', 'metrics'));
    }

    /**
     * Store new maintenance schedule.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'trailer_id' => ['nullable', 'uuid', 'exists:trailers,id'],
            'service_name' => ['required', 'string', 'max:255'],
            'interval_miles' => ['nullable', 'integer', 'min:100'],
            'interval_days' => ['nullable', 'integer', 'min:1'],
            'last_service_date' => ['nullable', 'date'],
            'last_service_odometer' => ['nullable', 'integer', 'min:0'],
            'next_service_date' => ['nullable', 'date'],
            'next_service_odometer' => ['nullable', 'integer', 'min:0'],
        ]);

        $truck = ! empty($validated['truck_id']) ? Truck::find($validated['truck_id']) : null;

        // Auto-compute next service date/odometer if not provided
        if (empty($validated['next_service_date']) && ! empty($validated['interval_days'])) {
            $baseDate = ! empty($validated['last_service_date']) ? Carbon::parse($validated['last_service_date']) : now();
            $validated['next_service_date'] = $baseDate->copy()->addDays((int) $validated['interval_days'])->toDateString();
        }

        if (empty($validated['next_service_odometer']) && ! empty($validated['interval_miles']) && $truck) {
            $baseOdo = $validated['last_service_odometer'] ?? $truck->current_odometer;
            $validated['next_service_odometer'] = $baseOdo + (int) $validated['interval_miles'];
        }

        $schedule = MaintenanceSchedule::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Maintenance schedule created successfully.',
                'schedule' => $schedule,
            ], 201);
        }

        return back()->with('success', "Maintenance schedule for '{$schedule->service_name}' added.");
    }

    /**
     * Trigger manual overdue scan (BR-014).
     */
    public function checkOverdue(Request $request): RedirectResponse|JsonResponse
    {
        $orgId = auth()->user()->organization_id;
        $count = $this->maintenanceService->checkAndFlagOverdueSchedules($orgId);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Overdue scan completed. {$count} schedules flagged overdue.",
                'overdue_count' => $count,
            ]);
        }

        return back()->with('success', "Overdue scan completed. {$count} units flagged for scheduled maintenance.");
    }
}
