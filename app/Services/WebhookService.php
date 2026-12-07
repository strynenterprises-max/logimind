<?php

namespace App\Services;

use App\Models\EldIntegration;
use App\Models\Truck;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WebhookService
{
    public function __construct(
        protected TrackingAndGeofenceService $trackingService,
        protected AuditService $auditService
    ) {}

    /**
     * Dispatch an outbound event to all subscribed active webhook endpoints.
     */
    public function dispatchEvent(string $organizationId, string $eventType, array $payload): array
    {
        $endpoints = WebhookEndpoint::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->get();

        $deliveries = [];

        foreach ($endpoints as $endpoint) {
            if ($endpoint->subscribesTo($eventType)) {
                $deliveries[] = $this->sendDelivery($endpoint, $eventType, $payload);
            }
        }

        return $deliveries;
    }

    /**
     * Send a single signed webhook delivery (HMAC-SHA256).
     */
    public function sendDelivery(WebhookEndpoint $endpoint, string $eventType, array $payload): WebhookDelivery
    {
        $eventId = (string) Str::uuid();
        $timestamp = time();
        $jsonPayload = json_encode([
            'event_id' => $eventId,
            'event_type' => $eventType,
            'timestamp' => $timestamp,
            'data' => $payload,
        ]);

        $signature = hash_hmac('sha256', "{$timestamp}.{$jsonPayload}", $endpoint->secret_hash);

        $delivery = WebhookDelivery::create([
            'organization_id' => $endpoint->organization_id,
            'webhook_endpoint_id' => $endpoint->id,
            'event_type' => $eventType,
            'event_id' => $eventId,
            'payload' => $payload,
            'signature' => $signature,
            'status' => WebhookDelivery::STATUS_PENDING,
            'attempts' => 1,
        ]);

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-LogiMind-Event' => $eventType,
                    'X-LogiMind-Signature' => "t={$timestamp},v1={$signature}",
                ])
                ->withBody($jsonPayload, 'application/json')
                ->post($endpoint->url);

            $status = $response->successful() ? WebhookDelivery::STATUS_DELIVERED : WebhookDelivery::STATUS_FAILED;

            $delivery->update([
                'response_status' => $response->status(),
                'response_body' => substr($response->body(), 0, 1000),
                'status' => $status,
                'delivered_at' => $response->successful() ? now() : null,
            ]);
        } catch (\Exception $e) {
            $delivery->update([
                'response_status' => 500,
                'response_body' => substr($e->getMessage(), 0, 1000),
                'status' => WebhookDelivery::STATUS_FAILED,
                'next_retry_at' => now()->addMinutes(5),
            ]);
        }

        return $delivery;
    }

    /**
     * INT-01: Ingest ELD provider telematics webhook (Samsara / Motive).
     * Enforces BR-015 (Idempotent coordinate intake).
     */
    public function ingestEldWebhook(string $provider, array $payload, ?string $signature = null): array
    {
        $integration = EldIntegration::where('provider', $provider)
            ->where('status', EldIntegration::STATUS_ACTIVE)
            ->first();

        $orgId = $integration?->organization_id ?? auth()->user()?->organization_id;

        // Support standard telematics payloads (Samsara/Motive vehicle location events)
        $vehicleIdentifier = $payload['vehicle_id'] ?? $payload['vehicle']['id'] ?? $payload['truck_number'] ?? null;
        $lat = (float) ($payload['location']['latitude'] ?? $payload['latitude'] ?? 0.0);
        $lng = (float) ($payload['location']['longitude'] ?? $payload['longitude'] ?? 0.0);
        $speed = (float) ($payload['location']['speed_mph'] ?? $payload['speed_mph'] ?? 0.0);
        $odometer = isset($payload['odometer_miles']) ? (int) $payload['odometer_miles'] : null;

        // Correlate with truck in fleet
        $truck = null;
        if ($vehicleIdentifier) {
            $truck = Truck::where('organization_id', $orgId)
                ->where(function ($q) use ($vehicleIdentifier) {
                    $q->where('unit_number', $vehicleIdentifier)
                        ->orWhere('vin', $vehicleIdentifier);
                })
                ->first();
        }

        $recordedAt = ! empty($payload['timestamp']) ? Carbon::parse($payload['timestamp']) : now();

        $pingResult = $this->trackingService->recordPing([
            'organization_id' => $orgId,
            'truck_id' => $truck?->id,
            'driver_id' => $truck?->assigned_driver_id,
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_mph' => $speed,
            'odometer_miles' => $odometer,
            'source' => 'eld_webhook',
            'recorded_at' => $recordedAt,
        ]);

        if ($integration) {
            $integration->update(['last_synced_at' => now()]);
        }

        return [
            'status' => 'ingested',
            'truck_unit' => $truck?->unit_number,
            'telematics' => $pingResult,
        ];
    }
}
