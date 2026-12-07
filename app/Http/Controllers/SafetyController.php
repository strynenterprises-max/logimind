<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\DriverDrugTest;
use App\Models\Load;
use App\Models\SafetyIncident;
use App\Models\Trailer;
use App\Models\Truck;
use App\Services\MaintenanceAndSafetyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SafetyController extends Controller
{
    public function __construct(
        protected MaintenanceAndSafetyService $safetyService
    ) {}

    /**
     * SAF-01 & SCR-082: Safety & Compliance Command Center.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = SafetyIncident::with(['driver', 'truck', 'reporter', 'investigator'])
            ->latest('incident_date');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($type = $request->input('incident_type')) {
            $query->where('incident_type', $type);
        }

        if ($severity = $request->input('severity')) {
            $query->where('severity', $severity);
        }

        $incidents = $query->paginate(15)->withQueryString();

        $metrics = [
            'total_incidents' => SafetyIncident::count(),
            'open_investigations' => SafetyIncident::whereIn('status', [SafetyIncident::STATUS_OPEN, SafetyIncident::STATUS_UNDER_INVESTIGATION])->count(),
            'dot_recordable' => SafetyIncident::where('is_dot_recordable', true)->count(),
            'total_claims' => SafetyIncident::sum('claim_cost_estimate'),
            'pending_drug_tests' => DriverDrugTest::where('result', DriverDrugTest::RESULT_PENDING)->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'incidents' => $incidents,
                'metrics' => $metrics,
            ]);
        }

        return view('safety.index', compact('incidents', 'metrics'));
    }

    /**
     * Create safety incident form.
     */
    public function createIncident(): View
    {
        $drivers = Driver::orderBy('first_name')->get();
        $trucks = Truck::orderBy('unit_number')->get();
        $trailers = Trailer::orderBy('unit_number')->get();
        $loads = Load::latest()->take(30)->get();

        return view('safety.incidents.create', compact('drivers', 'trucks', 'trailers', 'loads'));
    }

    /**
     * SAF-01: Store safety incident.
     */
    public function storeIncident(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'driver_id' => ['nullable', 'uuid', 'exists:drivers,id'],
            'truck_id' => ['nullable', 'uuid', 'exists:trucks,id'],
            'trailer_id' => ['nullable', 'uuid', 'exists:trailers,id'],
            'load_id' => ['nullable', 'uuid', 'exists:loads,id'],
            'incident_type' => ['required', 'string', 'in:collision,citation,spill,injury,cargo_theft,equipment_damage,near_miss'],
            'severity' => ['required', 'string', 'in:low,medium,high,critical_dot_recordable'],
            'incident_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:10'],
            'police_report_number' => ['nullable', 'string', 'max:100'],
            'issuing_agency' => ['nullable', 'string', 'max:100'],
            'is_preventable' => ['nullable', 'boolean'],
            'is_dot_recordable' => ['boolean'],
            'description' => ['required', 'string', 'max:2000'],
            'action_plan' => ['nullable', 'string', 'max:2000'],
            'claim_cost_estimate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $incident = $this->safetyService->recordIncident($validated, auth()->user());

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Safety incident logged successfully.',
                'incident' => $incident->load(['driver', 'truck']),
            ], 201);
        }

        return redirect()->route('safety.incidents.show', $incident)->with('success', "Incident {$incident->incident_number} logged.");
    }

    /**
     * View incident details.
     */
    public function showIncident(Request $request, SafetyIncident $incident): View|JsonResponse
    {
        $this->authorizeTenantAccess($incident);

        $incident->load(['driver', 'truck', 'trailer', 'load', 'reporter', 'investigator']);

        if ($request->wantsJson()) {
            return response()->json($incident);
        }

        return view('safety.incidents.show', compact('incident'));
    }

    /**
     * Update incident status or investigation findings.
     */
    public function updateIncident(Request $request, SafetyIncident $incident): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($incident);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:open,under_investigation,closed'],
            'action_plan' => ['nullable', 'string'],
            'claim_cost_estimate' => ['nullable', 'numeric', 'min:0'],
            'is_preventable' => ['nullable', 'boolean'],
        ]);

        if ($validated['status'] === 'closed' && $incident->status !== 'closed') {
            $validated['closed_at'] = now();
            $validated['investigated_by'] = auth()->id();
        }

        $incident->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Incident updated successfully.',
                'incident' => $incident,
            ]);
        }

        return redirect()->route('safety.incidents.show', $incident)->with('success', "Incident {$incident->incident_number} updated.");
    }

    /**
     * Drug & Alcohol Screening Register.
     */
    public function drugTestsIndex(Request $request): View|JsonResponse
    {
        $drugTests = DriverDrugTest::with('driver')
            ->latest('test_date')
            ->paginate(15);

        $drivers = Driver::where('status', 'active')->orderBy('first_name')->get();

        if ($request->wantsJson()) {
            return response()->json($drugTests);
        }

        return view('safety.drug-tests.index', compact('drugTests', 'drivers'));
    }

    /**
     * Store Drug Test Result.
     */
    public function storeDrugTest(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'uuid', 'exists:drivers,id'],
            'test_type' => ['required', 'string', 'in:pre_employment,random,post_accident,reasonable_suspicion,return_to_duty,follow_up'],
            'test_date' => ['required', 'date'],
            'result' => ['required', 'string', 'in:negative,positive,refusal,dilute,pending'],
            'testing_lab_name' => ['nullable', 'string', 'max:255'],
            'clearinghouse_reported' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $test = DriverDrugTest::create($validated);

        // If driver failed drug test, update driver status to suspended immediately!
        if ($test->isFailed()) {
            Driver::where('id', $validated['driver_id'])->update(['status' => 'suspended']);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Drug test record saved successfully.',
                'test' => $test->load('driver'),
            ], 201);
        }

        return back()->with('success', 'Drug test result recorded.');
    }

    protected function authorizeTenantAccess(SafetyIncident $incident): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $incident->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
