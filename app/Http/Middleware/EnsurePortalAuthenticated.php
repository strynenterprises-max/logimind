<?php

namespace App\Http\Middleware;

use App\Models\PortalUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalAuthenticated
{
    /**
     * Handle an incoming portal request.
     */
    public function handle(Request $request, Closure $next, ?string $requiredType = null): Response
    {
        $portalUserId = session('portal_user_id');

        if (! $portalUserId) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'PORTAL_UNAUTHENTICATED',
                    'message' => 'Portal authentication required.',
                ], 401);
            }

            return redirect()->route('portal.login')->with('error', 'Please log in to access the partner portal.');
        }

        $portalUser = PortalUser::find($portalUserId);

        if (! $portalUser || ! $portalUser->isActive()) {
            session()->forget(['portal_user_id', 'portal_type', 'portal_customer_id', 'portal_organization_id']);

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'PORTAL_INACTIVE',
                    'message' => 'Portal account is suspended or invalid.',
                ], 403);
            }

            return redirect()->route('portal.login')->with('error', 'Portal account is inactive.');
        }

        // Check required portal type (e.g. shipper vs broker)
        if ($requiredType && $portalUser->portal_type !== $requiredType) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'FORBIDDEN',
                    'message' => "Access denied. Required portal type: {$requiredType}.",
                ], 403);
            }

            abort(403, "Access denied. This portal is restricted to {$requiredType} accounts.");
        }

        // Bind portal user to container and request
        app()->instance('portal_user', $portalUser);
        $request->merge(['portal_user' => $portalUser]);

        return $next($request);
    }
}
