<?php

namespace App\Http\Controllers;

use App\Models\EldIntegration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EldController extends Controller
{
    /**
     * ELD Providers Register & API Connection Status.
     */
    public function index(Request $request): View|JsonResponse
    {
        $integrations = EldIntegration::all();

        if ($request->wantsJson()) {
            return response()->json($integrations);
        }

        return view('integrations.eld.index', compact('integrations'));
    }

    /**
     * Configure ELD Provider Connection.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', 'in:samsara,motive,geotab'],
            'api_key' => ['required', 'string'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ]);

        $integration = EldIntegration::updateOrCreate(
            [
                'organization_id' => auth()->user()->organization_id,
                'provider' => $validated['provider'],
            ],
            [
                'api_key' => $validated['api_key'],
                'webhook_secret' => $validated['webhook_secret'] ?? null,
                'status' => $validated['status'],
                'last_synced_at' => now(),
            ]
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "ELD Integration for [{$integration->provider}] configured.",
                'integration' => $integration,
            ], 201);
        }

        return back()->with('success', "ELD provider [{$integration->provider}] connected successfully.");
    }
}
