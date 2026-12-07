<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Driver;
use App\Models\Load;
use App\Models\LoadStop;
use App\Services\DriverMobileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DriverMobileController extends Controller
{
    public function __construct(
        protected DriverMobileService $mobileService
    ) {}

    /**
     * DRV-M01 & SCR-100: Driver Mobile Responsive Web PWA Dashboard.
     */
    public function app(Request $request): View|JsonResponse
    {
        $user = auth()->user();

        // Resolve driver from linked user account or query parameter for testing/emulation
        $driver = null;
        if ($user) {
            $driver = Driver::where('organization_id', $user->organization_id)
                ->where('user_id', $user->id)
                ->first();
        }

        if (! $driver && $request->filled('driver_id')) {
            $driver = Driver::find($request->input('driver_id'));
        }

        if (! $driver) {
            // Pick first active driver in organization for demo / preview
            $driver = Driver::where('organization_id', $user->organization_id ?? auth()->user()?->organization_id)
                ->where('status', 'active')
                ->first();
        }

        $activeLoad = $driver ? $this->mobileService->getActiveLoadForDriver($driver) : null;
        $nextStop = null;

        if ($activeLoad) {
            $nextStop = $activeLoad->stops()
                ->whereIn('status', ['pending', 'en_route', 'arrived'])
                ->orderBy('stop_sequence')
                ->first();
        }

        // Available drivers for selector switch
        $drivers = Driver::where('status', 'active')->orderBy('first_name')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'driver' => $driver,
                'active_load' => $activeLoad,
                'next_stop' => $nextStop,
            ]);
        }

        return view('driver.app', compact('driver', 'activeLoad', 'nextStop', 'drivers'));
    }

    /**
     * DRV-M02: Process tactical stop button press.
     * Actions: start_trip, arrive_pickup, loaded_depart, arrive_delivery, complete_delivery.
     */
    public function stopAction(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:start_trip,en_route_pickup,arrive_pickup,loaded_depart,arrive_delivery,complete_delivery'],
            'stop_id' => ['nullable', 'uuid', 'exists:load_stops,id'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        $stop = ! empty($validated['stop_id']) ? LoadStop::find($validated['stop_id']) : null;

        try {
            $updatedLoad = $this->mobileService->processStopAction(
                load: $load,
                action: $validated['action'],
                stop: $stop,
                lat: $validated['latitude'] ?? null,
                lng: $validated['longitude'] ?? null,
                actor: auth()->user()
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
                'message' => "Stop action [{$validated['action']}] processed.",
                'load' => $updatedLoad->fresh(['stops']),
            ]);
        }

        // If completed delivery, redirect to camera upload POD screen (SCR-101)
        if ($validated['action'] === 'complete_delivery') {
            return redirect()->route('driver.upload_pod', $load)->with('success', 'Delivery marked completed! Please take a photo of the signed POD.');
        }

        return back()->with('success', "Action [{$validated['action']}] confirmed.");
    }

    /**
     * SCR-101: Show Camera POD upload screen.
     */
    public function showUploadPod(Load $load): View
    {
        return view('driver.upload-pod', compact('load'));
    }

    /**
     * DRV-M03: Upload proof-of-delivery or bill-of-lading photo from camera.
     */
    public function uploadPod(Request $request, Load $load): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:15360', 'mimes:png,jpg,jpeg,pdf,webp'],
            'category' => ['nullable', 'string', 'in:proof_of_delivery,bill_of_lading,scale_ticket,lumper_receipt'],
        ]);

        $category = $validated['category'] ?? Document::CATEGORY_PROOF_OF_DELIVERY;

        $document = $this->mobileService->uploadMobileDocument(
            load: $load,
            file: $request->file('file'),
            category: $category,
            uploader: auth()->user()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Document uploaded successfully.',
                'document' => $document,
                'load_status' => $load->fresh()->status,
            ], 201);
        }

        return redirect()->route('driver.app')->with('success', 'Document captured successfully! Load updated.');
    }

    /**
     * Sync batch of offline recorded stop and GPS events.
     */
    public function syncOffline(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'uuid', 'exists:drivers,id'],
            'events' => ['required', 'array'],
            'events.*.event_type' => ['required', 'string'],
            'events.*.idempotency_key' => ['required', 'string'],
            'events.*.payload' => ['required', 'array'],
        ]);

        $driver = Driver::findOrFail($validated['driver_id']);
        $result = $this->mobileService->syncOfflineBatch($driver, $validated['events'], auth()->user());

        return response()->json([
            'message' => 'Offline queue synced successfully.',
            'synced_count' => $result['synced_count'],
            'details' => $result['details'],
        ]);
    }

    /**
     * Mobile GPS heartbeat.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'uuid', 'exists:drivers,id'],
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'device_id' => ['nullable', 'string'],
        ]);

        $driver = Driver::findOrFail($validated['driver_id']);
        $session = $this->mobileService->updateMobileSession(
            driver: $driver,
            lat: (float) $validated['latitude'],
            lng: (float) $validated['longitude'],
            deviceId: $validated['device_id'] ?? null
        );

        return response()->json([
            'status' => 'online',
            'session_id' => $session->id,
            'last_active_at' => $session->last_active_at->toIso8601String(),
        ]);
    }
}
