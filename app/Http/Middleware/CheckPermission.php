<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Handle an incoming request.
     * Evaluates permission server-side: union of roles plus overrides, deny wins, deny by default.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if (! $user->hasPermission($permission)) {
            $this->auditService->log(
                action: 'permission.denied',
                entity: null,
                oldValues: null,
                newValues: [
                    'attempted_permission' => $permission,
                    'user_id' => $user->id,
                    'organization_id' => $user->organization_id,
                ],
                flags: ['is_security_alert' => true]
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'FORBIDDEN',
                    'message' => "Permission denied for '{$permission}'.",
                ], 403);
            }

            abort(403, "Access denied. You do not have the required permission: [{$permission}].");
        }

        return $next($request);
    }
}
