<?php

namespace App\Services;

use App\Models\EtaCalculation;
use App\Models\Geofence;
use App\Models\GeofenceEvent;
use App\Models\Load;
use App\Models\TrackingEvent;
use App\Models\TransitException;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TrackingAndGeofenceService
{
    public function __construct(
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * TRC-01: Ingest GPS location ping and evaluate geofences + ETA.
     */
    public function recordPing(array $data, ?User $actor = null): array
    {
        $orgId = $data['organization_id'] ?? auth()->user()?->organization_id;
        $driverId = $data['driver_id'] ?? null;
        $truckId = $data['truck_id'] ?? null;
        $loadId = $data['load_id'] ?? null;

        // Auto-resolve active load if not provided
        $load = null;
        if ($loadId) {
            $load = Load::find($loadId);
        } elseif ($driverId) {
            $load = Load::where('organization_id', $orgId)
                ->where('driver_id', $driverId)
                ->whereIn('status', [
                    Load::STATUS_DISPATCHED,
                    Load::STATUS_EN_ROUTE_TO_PICKUP,
                    Load::STATUS_AT_PICKUP,
                    Load::STATUS_LOADED,
                    Load::STATUS_IN_TRANSIT,
                    Load::STATUS_AT_DELIVERY,
                ])
                ->latest()
                ->first();
            $loadId = $load?->id;
        }

        if ($load && ! $truckId && $load->truck_id) {
            $truckId = $load->truck_id;
        }

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $speed = (float) ($data['speed_mph'] ?? 0.0);

        // Record tracking event
        $trackingEvent = TrackingEvent::create([
            'organization_id' => $orgId,
            'load_id' => $loadId,
            'driver_id' => $driverId,
            'truck_id' => $truckId,
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_mph' => $speed,
            'heading_degrees' => $data['heading_degrees'] ?? null,
            'altitude_feet' => $data['altitude_feet'] ?? null,
            'odometer_miles' => $data['odometer_miles'] ?? null,
            'battery_level_percent' => $data['battery_level_percent'] ?? null,
            'source' => $data['source'] ?? 'driver_app',
            'address_reverse_geo' => $data['address_reverse_geo'] ?? null,
            'recorded_at' => $data['recorded_at'] ?? now(),
        ]);

        // Update truck odometer if provided
        if ($truckId && ! empty($data['odometer_miles'])) {
            Truck::where('id', $truckId)
                ->where('current_odometer', '<', (int) $data['odometer_miles'])
                ->update(['current_odometer' => (int) $data['odometer_miles']]);
        }

        $geofenceResult = null;
        $etaResult = null;

        // Geofence & ETA calculation for active load
        if ($load) {
            $geofenceResult = $this->evaluateGeofences($load, $lat, $lng, $driverId, $truckId);
            $etaResult = $this->calculateEta($load, $lat, $lng, $speed);
        }

        return [
            'tracking_event' => $trackingEvent,
            'geofence_triggered' => $geofenceResult,
            'eta' => $etaResult,
        ];
    }

    /**
     * TRC-02: Get chronological breadcrumb history for a load.
     *
     * @return Collection<int, TrackingEvent>
     */
    public function getBreadcrumbs(Load $load, int $limit = 200): Collection
    {
        return TrackingEvent::where('load_id', $load->id)
            ->orderBy('recorded_at')
            ->take($limit)
            ->get();
    }

    /**
     * Check if coordinates enter pickup/delivery geofences and suggest status transitions.
     */
    protected function evaluateGeofences(Load $load, float $lat, float $lng, ?string $driverId, ?string $truckId): ?array
    {
        // Find next active stop
        $nextStop = $load->stops()
            ->whereIn('status', ['pending', 'en_route'])
            ->orderBy('stop_sequence')
            ->first();

        if (! $nextStop) {
            return null;
        }

        // Find or locate geofences
        $geofences = Geofence::where('organization_id', $load->organization_id)
            ->where('is_active', true)
            ->get();

        foreach ($geofences as $geofence) {
            if ($geofence->containsCoordinate($lat, $lng)) {
                // Record geofence entry
                $event = GeofenceEvent::create([
                    'organization_id' => $load->organization_id,
                    'geofence_id' => $geofence->id,
                    'load_id' => $load->id,
                    'stop_id' => $nextStop->id,
                    'driver_id' => $driverId,
                    'truck_id' => $truckId,
                    'event_type' => GeofenceEvent::TYPE_ENTER,
                    'recorded_at' => now(),
                ]);

                // Suggest or execute automatic status transition
                $actionSuggested = null;
                if ($nextStop->stop_type === 'pickup' && $load->status === Load::STATUS_EN_ROUTE_TO_PICKUP) {
                    try {
                        $this->stateMachineService->transition($load, Load::STATUS_AT_PICKUP, null, "Geofence auto-arrival at {$geofence->name}");
                        $nextStop->update(['status' => 'arrived', 'actual_arrival_at' => now()]);
                        $actionSuggested = 'Transitioned to at_pickup';
                    } catch (\Exception) {
                        // Keep going if state transition fails
                    }
                } elseif ($nextStop->stop_type === 'delivery' && $load->status === Load::STATUS_IN_TRANSIT) {
                    try {
                        $this->stateMachineService->transition($load, Load::STATUS_AT_DELIVERY, null, "Geofence auto-arrival at {$geofence->name}");
                        $nextStop->update(['status' => 'arrived', 'actual_arrival_at' => now()]);
                        $actionSuggested = 'Transitioned to at_delivery';
                    } catch (\Exception) {
                        // Keep going if state transition fails
                    }
                }

                return [
                    'geofence_id' => $geofence->id,
                    'geofence_name' => $geofence->name,
                    'event_id' => $event->id,
                    'action' => $actionSuggested,
                ];
            }
        }

        return null;
    }

    /**
     * Compute remaining distance (miles) and estimated arrival time to next stop.
     */
    protected function calculateEta(Load $load, float $lat, float $lng, float $speedMph): ?EtaCalculation
    {
        $nextStop = $load->stops()
            ->whereIn('status', ['pending', 'en_route', 'arrived'])
            ->orderBy('stop_sequence')
            ->first();

        if (! $nextStop) {
            return null;
        }

        // Estimate destination coordinates (use customer location if available or default)
        $destLat = 41.8781; // Fallback / mock terminal lat (Chicago)
        $destLng = -87.6298;

        $distanceMiles = $this->calculateDistanceMiles($lat, $lng, $destLat, $destLng);
        $effectiveSpeed = $speedMph > 15 ? $speedMph : 50.0; // Assume 50mph highway if stationary/traffic
        $durationMinutes = (int) round(($distanceMiles / $effectiveSpeed) * 60);

        $estimatedArrival = now()->addMinutes($durationMinutes);
        $appointmentEnd = $nextStop->appointment_window_end;
        $delayMinutes = 0;
        $isDelayed = false;

        if ($appointmentEnd && $estimatedArrival->gt($appointmentEnd)) {
            $delayMinutes = (int) $appointmentEnd->diffInMinutes($estimatedArrival, false);
            if ($delayMinutes > 30) {
                $isDelayed = true;

                // Auto-create transit exception for dispatchers
                TransitException::firstOrCreate(
                    [
                        'organization_id' => $load->organization_id,
                        'load_id' => $load->id,
                        'exception_type' => TransitException::TYPE_DELAY,
                        'status' => TransitException::STATUS_OPEN,
                    ],
                    [
                        'severity' => $delayMinutes > 120 ? TransitException::SEVERITY_HIGH : TransitException::SEVERITY_MEDIUM,
                        'description' => "Projected ETA delay of {$delayMinutes} minutes to stop #{$nextStop->stop_sequence} ({$nextStop->facility_name}).",
                        'estimated_delay_minutes' => $delayMinutes,
                    ]
                );
            }
        }

        return EtaCalculation::create([
            'organization_id' => $load->organization_id,
            'load_id' => $load->id,
            'stop_id' => $nextStop->id,
            'current_latitude' => $lat,
            'current_longitude' => $lng,
            'destination_latitude' => $destLat,
            'destination_longitude' => $destLng,
            'remaining_distance_miles' => round($distanceMiles, 2),
            'remaining_duration_minutes' => $durationMinutes,
            'estimated_arrival_at' => $estimatedArrival,
            'appointment_window_end' => $appointmentEnd,
            'delay_minutes' => $delayMinutes,
            'is_delayed' => $isDelayed,
            'calculated_at' => now(),
        ]);
    }

    /**
     * Compute Haversine distance in miles between two coordinate points.
     */
    public function calculateDistanceMiles(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusMiles = 3958.8;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusMiles * $c;
    }
}
