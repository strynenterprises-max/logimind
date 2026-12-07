<?php

namespace App\Http\Controllers;

use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Services\WebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebhookController extends Controller
{
    public function __construct(
        protected WebhookService $webhookService
    ) {}

    /**
     * Webhook Endpoints & Delivery Logs Dashboard.
     */
    public function index(Request $request): View|JsonResponse
    {
        $endpoints = WebhookEndpoint::withCount('deliveries')->latest()->paginate(10, ['*'], 'endpoints_page');

        $deliveries = WebhookDelivery::with('endpoint')
            ->latest()
            ->paginate(15, ['*'], 'deliveries_page');

        $metrics = [
            'total_endpoints' => WebhookEndpoint::count(),
            'active_endpoints' => WebhookEndpoint::where('is_active', true)->count(),
            'total_deliveries' => WebhookDelivery::count(),
            'failed_deliveries' => WebhookDelivery::where('status', WebhookDelivery::STATUS_FAILED)->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'endpoints' => $endpoints,
                'deliveries' => $deliveries,
                'metrics' => $metrics,
            ]);
        }

        return view('integrations.webhooks.index', compact('endpoints', 'deliveries', 'metrics'));
    }

    /**
     * Store new Outbound Webhook Endpoint.
     */
    public function storeEndpoint(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => [
                'required',
                'url',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $parsed = parse_url((string) $value);
                    $scheme = strtolower($parsed['scheme'] ?? '');
                    $host = strtolower($parsed['host'] ?? '');

                    if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
                        $fail('The webhook URL must use HTTP or HTTPS with a valid host.');

                        return;
                    }

                    if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                        $fail('Localhost and loopback webhook URLs are not permitted.');

                        return;
                    }

                    $resolvedIp = gethostbyname($host);
                    if (filter_var($resolvedIp, FILTER_VALIDATE_IP) && ! filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        $fail('Webhook URLs resolving to private or reserved IP ranges are not permitted.');
                    }
                },
            ],
            'events' => ['required', 'array', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $secret = 'whsec_'.Str::random(32);

        $endpoint = WebhookEndpoint::create([
            'name' => $validated['name'],
            'url' => $validated['url'],
            'secret_hash' => $secret,
            'events' => $validated['events'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Webhook endpoint registered successfully.',
                'endpoint' => $endpoint,
                'secret' => $secret,
            ], 201);
        }

        return back()->with('success', "Webhook endpoint [{$endpoint->name}] registered with HMAC signing secret.");
    }

    /**
     * Delete Webhook Endpoint.
     */
    public function destroyEndpoint(Request $request, WebhookEndpoint $endpoint): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($endpoint);

        $endpoint->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Webhook endpoint deleted.']);
        }

        return back()->with('success', 'Webhook endpoint deleted.');
    }

    /**
     * Trigger a mock test delivery to verify endpoint.
     */
    public function testDelivery(Request $request, WebhookEndpoint $endpoint): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($endpoint);

        $mockPayload = [
            'test_event' => true,
            'message' => 'LogiMind TMS webhook test delivery ping',
            'timestamp' => now()->toIso8601String(),
        ];

        $delivery = $this->webhookService->sendDelivery($endpoint, 'ping.test', $mockPayload);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Test delivery completed.',
                'delivery' => $delivery,
            ]);
        }

        return back()->with('success', "Test delivery sent. HTTP Status: {$delivery->response_status}");
    }

    /**
     * INT-01: Inbound ELD Telematics Webhook Intake (Samsara / Motive / Geotab).
     * Enforces BR-015.
     */
    public function eldInbound(Request $request, string $provider): JsonResponse
    {
        $payload = $request->all();

        $result = $this->webhookService->ingestEldWebhook(
            provider: $provider,
            payload: $payload,
            signature: $request->header('X-ELD-Signature')
        );

        return response()->json([
            'status' => 'success',
            'message' => "ELD telemetry ping from provider [{$provider}] ingested.",
            'result' => $result,
        ], 200);
    }

    protected function authorizeTenantAccess(WebhookEndpoint $endpoint): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $endpoint->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
