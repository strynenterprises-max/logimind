<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\Scopes\TenantScope;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantContext
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // BR-001: Controllers never accept a tenant ID from a client
        if ($request->has('organization_id') && ! auth()->user()?->is_super_admin) {
            $this->auditService->logSecurityEvent(
                action: 'security.client_tenant_injection_attempt',
                reason: 'Client supplied organization_id parameter in payload',
                details: ['injected_id' => $request->input('organization_id')]
            );

            // Strip the parameter from the request
            $request->request->remove('organization_id');
            $request->query->remove('organization_id');
        }

        $tenantId = TenantScope::resolveCurrentTenantId();

        if ($tenantId) {
            app()->instance('current_tenant_id', $tenantId);
            $tenant = Organization::find($tenantId);
            if ($tenant) {
                app()->instance('current_tenant', $tenant);
            }
        }

        return $next($request);
    }
}
