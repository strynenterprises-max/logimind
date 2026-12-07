<?php

namespace App\Http\Controllers;

use App\Models\Load;
use App\Models\LoadStop;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LoadStopController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * STP-01: Add a new stop to a load.
     */
    public function store(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'stop_sequence' => ['required', 'integer'],
            'stop_type' => ['required', 'string', 'in:pickup,delivery,waypoint'],
            'facility_name' => ['required', 'string', 'max:255'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:10'],
            'postal_code' => ['required', 'string', 'max:20'],
            'appointment_required' => ['boolean'],
            'appointment_window_start' => ['nullable', 'date'],
            'appointment_window_end' => ['nullable', 'date'],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'reference_numbers' => ['nullable', 'string', 'max:100'],
            'special_instructions' => ['nullable', 'string'],
        ]);

        $validated['organization_id'] = $load->organization_id;
        $validated['appointment_required'] = $request->boolean('appointment_required');
        $stop = $load->stops()->create($validated);

        $this->auditService->log(
            action: 'load.stop_added',
            auditableType: Load::class,
            auditableId: $load->id,
            oldValues: null,
            newValues: ['stop_id' => $stop->id, 'facility' => $stop->facility_name]
        );

        if ($request->wantsJson()) {
            return response()->json($stop, 201);
        }

        return back()->with('success', 'Stop added successfully.');
    }

    /**
     * STP-01: Update stop status or arrival/departure actuals.
     */
    public function update(Request $request, Load $load, LoadStop $stop): RedirectResponse|JsonResponse
    {
        if ($stop->load_id !== $load->id) {
            abort(404);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'in:pending,en_route,arrived,completed,skipped'],
            'actual_arrival_at' => ['nullable', 'date'],
            'actual_departure_at' => ['nullable', 'date'],
            'reference_numbers' => ['nullable', 'string', 'max:100'],
            'special_instructions' => ['nullable', 'string'],
        ]);

        $oldValues = $stop->toArray();
        $stop->update(array_filter($validated, fn ($val) => ! is_null($val)));

        $this->auditService->log(
            action: 'load.stop_updated',
            auditableType: LoadStop::class,
            auditableId: $stop->id,
            oldValues: $oldValues,
            newValues: $stop->toArray()
        );

        if ($request->wantsJson()) {
            return response()->json($stop);
        }

        return back()->with('success', "Stop sequence #{$stop->stop_sequence} updated.");
    }

    /**
     * STP-01: Delete stop from load.
     */
    public function destroy(Request $request, Load $load, LoadStop $stop): RedirectResponse|JsonResponse
    {
        if ($stop->load_id !== $load->id) {
            abort(404);
        }

        $stop->delete();

        $this->auditService->log(
            action: 'load.stop_deleted',
            auditableType: Load::class,
            auditableId: $load->id,
            oldValues: ['stop_id' => $stop->id],
            newValues: null
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Stop deleted successfully.']);
        }

        return back()->with('success', 'Stop removed from load.');
    }
}
