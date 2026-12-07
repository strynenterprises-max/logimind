<?php

namespace App\Http\Controllers;

use App\Services\PortalAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function __construct(
        protected PortalAuthService $portalAuthService
    ) {}

    /**
     * Show portal partner login view.
     */
    public function showLogin(): View
    {
        return view('portal.login');
    }

    /**
     * Authenticate portal partner user.
     */
    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'organization_slug' => ['nullable', 'string'],
        ]);

        try {
            $portalUser = $this->portalAuthService->authenticate(
                email: $validated['email'],
                password: $validated['password'],
                organizationSlug: $validated['organization_slug'] ?? null
            );
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withInput($request->only('email'))->withErrors($e->errors());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Portal authenticated successfully.',
                'user' => $portalUser,
            ]);
        }

        if ($portalUser->isShipper()) {
            return redirect()->route('portal.shipper.loads')->with('success', "Welcome to the Shipper Portal, {$portalUser->first_name}.");
        }

        return redirect()->route('portal.broker.loads')->with('success', "Welcome to the Freight Broker Portal, {$portalUser->first_name}.");
    }

    /**
     * Logout portal user.
     */
    public function logout(Request $request): RedirectResponse|JsonResponse
    {
        $this->portalAuthService->logout();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Portal session logged out.']);
        }

        return redirect()->route('portal.login')->with('success', 'Logged out from partner portal.');
    }
}
