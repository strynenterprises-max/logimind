<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverMobileSession;
use App\Models\DriverOfflineEvent;
use App\Models\Load;
use App\Models\LoadStop;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DriverMobileService
{
    public function __construct(
        protected LoadStateMachineService $stateMachineService,
        protected TrackingAndGeofenceService $trackingService,
        protected DocumentService $documentService,
        protected AuditService $auditService
    ) {}

    /**
     * DRV-M01: Get active freight load and active stops for a driver.
     */
    public function getActiveLoadForDriver(Driver $driver): ?Load
    {
        return Load::where('organization_id', $driver->organization_id)
            ->where('driver_id', $driver->id)
            ->whereIn('status', [
                Load::STATUS_ASSIGNED,
                Load::STATUS_DISPATCHED,
                Load::STATUS_EN_ROUTE_TO_PICKUP,
                Load::STATUS_AT_PICKUP,
                Load::STATUS_LOADED,
                Load::STATUS_IN_TRANSIT,
                Load::STATUS_AT_DELIVERY,
                Load::STATUS_DELIVERED,
                Load::STATUS_POD_PENDING,
                Load::STATUS_POD_RECEIVED,
            ])
            ->with(['stops', 'customer', 'truck', 'trailer', 'documents'])
            ->latest('updated_at')
            ->first();
    }

    /**
     * DRV-M02: Process a tactile stop action from driver smartphone.
     * Actions: start_trip, arrive_pickup, loaded_depart, arrive_delivery, complete_delivery.
     *
     * @throws ValidationException
     */
    public function processStopAction(
        Load $load,
        string $action,
        ?LoadStop $stop = null,
        ?float $lat = null,
        ?float $lng = null,
        ?User $actor = null
    ): Load {
        return DB::transaction(function () use ($load, $action, $stop, $lat, $lng, $actor) {
            $reason = "Driver mobile action: {$action}";

            switch ($action) {
                case 'start_trip':
                case 'en_route_pickup':
                    if ($this->stateMachineService->canTransition($load, Load::STATUS_EN_ROUTE_TO_PICKUP)) {
                        $this->stateMachineService->transition($load, Load::STATUS_EN_ROUTE_TO_PICKUP, $actor, 'Driver rolling to pickup', $lat, $lng);
                    }
                    if ($stop && $stop->status === 'pending') {
                        $stop->update(['status' => 'en_route']);
                    }
                    break;

                case 'arrive_pickup':
                    if ($this->stateMachineService->canTransition($load, Load::STATUS_AT_PICKUP)) {
                        $this->stateMachineService->transition($load, Load::STATUS_AT_PICKUP, $actor, 'Driver arrived at pickup facility', $lat, $lng);
                    }
                    if ($stop) {
                        $stop->update(['status' => 'arrived', 'actual_arrival_at' => now()]);
                    }
                    break;

                case 'loaded_depart':
                    if ($this->stateMachineService->canTransition($load, Load::STATUS_LOADED)) {
                        $this->stateMachineService->transition($load, Load::STATUS_LOADED, $actor, 'Cargo loaded on tractor', $lat, $lng);
                    }
                    if ($this->stateMachineService->canTransition($load, Load::STATUS_IN_TRANSIT)) {
                        $this->stateMachineService->transition($load, Load::STATUS_IN_TRANSIT, $actor, 'Driver in transit to destination', $lat, $lng);
                    }
                    if ($stop) {
                        $stop->update(['status' => 'completed', 'actual_departure_at' => now()]);
                    }
                    break;

                case 'arrive_delivery':
                    if ($this->stateMachineService->canTransition($load, Load::STATUS_AT_DELIVERY)) {
                        $this->stateMachineService->transition($load, Load::STATUS_AT_DELIVERY, $actor, 'Driver arrived at delivery destination', $lat, $lng);
                    }
                    if ($stop) {
                        $stop->update(['status' => 'arrived', 'actual_arrival_at' => now()]);
                    }
                    break;

                case 'complete_delivery':
                    if ($this->stateMachineService->canTransition($load, Load::STATUS_DELIVERED)) {
                        $this->stateMachineService->transition($load, Load::STATUS_DELIVERED, $actor, 'Cargo delivered and unloaded', $lat, $lng);
                    }
                    if ($this->stateMachineService->canTransition($load, Load::STATUS_POD_PENDING)) {
                        $this->stateMachineService->transition($load, Load::STATUS_POD_PENDING, $actor, 'Waiting for signed POD photo', $lat, $lng);
                    }
                    if ($stop) {
                        $stop->update(['status' => 'completed', 'actual_departure_at' => now()]);
                    }
                    break;

                default:
                    throw ValidationException::withMessages([
                        'action' => ["Unsupported driver stop action [{$action}]."],
                    ])->status(422);
            }

            // Ingest GPS coordinates if supplied
            if (! is_null($lat) && ! is_null($lng)) {
                $this->trackingService->recordPing([
                    'organization_id' => $load->organization_id,
                    'load_id' => $load->id,
                    'driver_id' => $load->driver_id,
                    'truck_id' => $load->truck_id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'source' => 'driver_app',
                ], $actor);
            }

            $this->auditService->log(
                action: 'driver.stop_action_executed',
                auditableType: Load::class,
                auditableId: $load->id,
                oldValues: null,
                newValues: ['action' => $action, 'status' => $load->status, 'stop_id' => $stop?->id],
                flags: ['mobile_action' => true],
                organizationId: $load->organization_id
            );

            return $load;
        });
    }

    /**
     * DRV-M03: Upload proof-of-delivery or bill-of-lading from mobile camera.
     */
    public function uploadMobileDocument(
        Load $load,
        UploadedFile $file,
        string $category = Document::CATEGORY_PROOF_OF_DELIVERY,
        ?User $uploader = null
    ): Document {
        $document = $this->documentService->upload(
            file: $file,
            documentable: $load,
            category: $category,
            uploader: $uploader
        );

        // If POD uploaded, progress load state machine to POD Received
        if ($category === Document::CATEGORY_PROOF_OF_DELIVERY) {
            if ($this->stateMachineService->canTransition($load, Load::STATUS_POD_RECEIVED)) {
                $this->stateMachineService->transition(
                    load: $load,
                    targetStatus: Load::STATUS_POD_RECEIVED,
                    actor: $uploader,
                    reason: "Signed POD uploaded via driver mobile camera ({$document->file_name})"
                );
            }
        }

        return $document;
    }

    /**
     * Ingest batch of queued events recorded while driver was offline (dead zone sync).
     */
    public function syncOfflineBatch(Driver $driver, array $events, ?User $actor = null): array
    {
        $syncedCount = 0;
        $results = [];

        foreach ($events as $eventData) {
            $idempotencyKey = $eventData['idempotency_key'] ?? (string) Str::uuid();

            // Check if already processed
            $existing = DriverOfflineEvent::where('organization_id', $driver->organization_id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                $results[] = ['idempotency_key' => $idempotencyKey, 'status' => 'duplicate_ignored'];

                continue;
            }

            $eventType = $eventData['event_type'] ?? 'gps_ping';
            $loadId = $eventData['load_id'] ?? null;
            $stopId = $eventData['stop_id'] ?? null;
            $payload = $eventData['payload'] ?? [];
            $clientTimestamp = ! empty($eventData['client_timestamp']) ? Carbon::parse($eventData['client_timestamp']) : now();

            $load = $loadId ? Load::find($loadId) : null;
            $stop = $stopId ? LoadStop::find($stopId) : null;

            // Execute offline action
            if ($eventType === 'stop_action' && $load && ! empty($payload['action'])) {
                try {
                    $this->processStopAction(
                        load: $load,
                        action: $payload['action'],
                        stop: $stop,
                        lat: $payload['latitude'] ?? null,
                        lng: $payload['longitude'] ?? null,
                        actor: $actor
                    );
                } catch (\Exception) {
                    // Suppress and continue sync
                }
            } elseif ($eventType === 'gps_ping' && ! empty($payload['latitude']) && ! empty($payload['longitude'])) {
                $this->trackingService->recordPing([
                    'organization_id' => $driver->organization_id,
                    'load_id' => $loadId,
                    'driver_id' => $driver->id,
                    'truck_id' => $load?->truck_id,
                    'latitude' => $payload['latitude'],
                    'longitude' => $payload['longitude'],
                    'speed_mph' => $payload['speed_mph'] ?? 0,
                    'recorded_at' => $clientTimestamp,
                    'source' => 'driver_app_offline_sync',
                ], $actor);
            }

            DriverOfflineEvent::create([
                'organization_id' => $driver->organization_id,
                'driver_id' => $driver->id,
                'load_id' => $loadId,
                'stop_id' => $stopId,
                'event_type' => $eventType,
                'payload' => $payload,
                'idempotency_key' => $idempotencyKey,
                'client_timestamp' => $clientTimestamp,
                'synced_at' => now(),
            ]);

            $syncedCount++;
            $results[] = ['idempotency_key' => $idempotencyKey, 'status' => 'synced'];
        }

        return [
            'synced_count' => $syncedCount,
            'details' => $results,
        ];
    }

    /**
     * Heartbeat ping to keep mobile driver session active and update position.
     */
    public function updateMobileSession(
        Driver $driver,
        ?float $lat = null,
        ?float $lng = null,
        ?string $deviceId = null
    ): DriverMobileSession {
        return DriverMobileSession::updateOrCreate(
            [
                'organization_id' => $driver->organization_id,
                'driver_id' => $driver->id,
            ],
            [
                'device_id' => $deviceId,
                'is_online' => true,
                'last_latitude' => $lat,
                'last_longitude' => $lng,
                'last_active_at' => now(),
            ]
        );
    }
}
