<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMfaVerified
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Check if user requires MFA
        if ($user->requiresMfa()) {
            $isMfaVerified = (bool) session('mfa_verified', false);

            // If user verified MFA recently (within 12 hours), accept and persist session
            if (! $isMfaVerified && $user->mfa_verified_at && $user->mfa_verified_at->isAfter(now()->subHours(12))) {
                $isMfaVerified = true;
                session(['mfa_verified' => true]);
            }

            // API token verification flag check
            if ($request->bearerToken() && $user->currentAccessToken()) {
                $isMfaVerified = $user->currentAccessToken()->can('mfa:verified') || ! $user->mfa_enabled;
            }

            if (! $isMfaVerified) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'error' => 'MFA_REQUIRED',
                        'message' => 'Multi-factor authentication verification required.',
                    ], 403);
                }

                if (! $request->is('mfa*') && ! $request->is('logout')) {
                    return redirect()->route('mfa.challenge');
                }
            }
        }

        return $next($request);
    }
}
