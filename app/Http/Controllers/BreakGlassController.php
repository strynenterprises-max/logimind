<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Services\BreakGlassService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BreakGlassController extends Controller
{
    public function __construct(
        protected BreakGlassService $breakGlassService
    ) {}

    /**
     * Start an audited break-glass access session into a tenant.
     */
    public function start(Request $request): RedirectResponse|JsonResponse
    {
        $superAdmin = auth()->user();

        if (! $superAdmin || ! $superAdmin->is_super_admin) {
            abort(403, 'Only Platform Super Administrators can request break-glass access.');
        }

        $validated = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:120'],
        ]);

        $organization = Organization::findOrFail($validated['organization_id']);
        $duration = $validated['duration_minutes'] ?? 60;

        $session = $this->breakGlassService->startSession(
            superAdmin: $superAdmin,
            organization: $organization,
            reason: $validated['reason'],
            durationMinutes: $duration
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Break-glass session started. All actions are audited.',
                'session' => $session,
            ]);
        }

        return redirect()->route('dashboard')
            ->with('warning', "ACTIVE BREAK-GLASS SESSION: You are impersonating [{$organization->name}]. Expires in {$duration} minutes.");
    }

    /**
     * Terminate the active break-glass session.
     */
    public function terminate(Request $request): RedirectResponse|JsonResponse
    {
        $session = $this->breakGlassService->getActiveSession();

        if ($session) {
            $this->breakGlassService->terminateSession($session);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Break-glass session terminated.']);
        }

        return redirect()->route('dashboard')
            ->with('success', 'Break-glass session terminated successfully.');
    }
}
