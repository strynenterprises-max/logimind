<?php

namespace App\Http\Controllers;

use App\Models\SsoProvider;
use App\Services\AuditService;
use App\Services\EnterpriseSsoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SsoController extends Controller
{
    public function __construct(
        protected EnterpriseSsoService $ssoService,
        protected AuditService $auditService
    ) {}

    /**
     * Admin: SSO Providers Configuration Screen.
     */
    public function index(Request $request): View|JsonResponse
    {
        $providers = SsoProvider::latest()->paginate(10);

        if ($request->wantsJson()) {
            return response()->json($providers);
        }

        return view('admin.sso.index', compact('providers'));
    }

    /**
     * Store new Enterprise SSO Provider.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'provider_name' => ['required', 'string', 'max:255'],
            'protocol' => ['required', 'string', 'in:saml2,oidc'],
            'entity_id' => ['required', 'string', 'max:255'],
            'sso_url' => ['required', 'url', 'max:500'],
            'slo_url' => ['nullable', 'url', 'max:500'],
            'x509_certificate' => ['nullable', 'string'],
            'metadata_url' => ['nullable', 'url', 'max:500'],
            'email_domain' => ['required', 'string', 'max:100'],
            'enforce_sso' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $validated['organization_id'] = auth()->user()->organization_id;
        $validated['email_domain'] = strtolower($validated['email_domain']);
        $validated['enforce_sso'] = $request->boolean('enforce_sso');
        $validated['is_active'] = $request->boolean('is_active', true);

        $provider = SsoProvider::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "SSO Provider [{$provider->provider_name}] configured successfully.",
                'provider' => $provider,
            ], 201);
        }

        return back()->with('success', "SSO Provider [{$provider->provider_name}] configured for @{$provider->email_domain}.");
    }

    /**
     * Delete SSO Provider.
     */
    public function destroy(Request $request, SsoProvider $provider): RedirectResponse|JsonResponse
    {
        $this->authorizeTenantAccess($provider);

        $provider->delete();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'SSO provider deleted.']);
        }

        return back()->with('success', 'SSO provider configuration removed.');
    }

    /**
     * SP-Initiated SSO Login Redirect.
     */
    public function loginRedirect(SsoProvider $provider): RedirectResponse
    {
        if (! $provider->isActive()) {
            abort(403, 'SSO provider is inactive.');
        }

        return redirect()->away($provider->sso_url);
    }

    /**
     * SAML 2.0 Assertion Consumer Service (ACS) endpoint.
     */
    public function acs(Request $request, SsoProvider $provider): RedirectResponse|JsonResponse
    {
        $samlResponse = $request->all();

        // Support mock/simulated assertion or standard SAML payload
        $attributes = [
            'email' => $request->input('email') ?? $request->input('NameID') ?? 'sso.user@'.$provider->email_domain,
            'first_name' => $request->input('first_name', 'Enterprise'),
            'last_name' => $request->input('last_name', 'Employee'),
        ];

        try {
            $user = $this->ssoService->processSamlAcs($provider, $attributes);
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return redirect()->route('login')->withErrors($e->errors());
        }

        Auth::login($user);
        session(['mfa_verified' => true]); // Delegated to Enterprise IdP

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'SSO authentication successful.',
                'user' => $user,
            ]);
        }

        return redirect()->route('dashboard')->with('success', "Signed in via {$provider->provider_name} SSO.");
    }

    /**
     * Export SAML 2.0 Service Provider (SP) Metadata XML.
     */
    public function metadata(SsoProvider $provider): Response
    {
        $entityId = url('/sso/'.$provider->id.'/metadata');
        $acsUrl = url('/sso/'.$provider->id.'/acs');

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<md:EntityDescriptor xmlns:md="urn:oasis:names:tc:SAML:2.0:metadata" entityID="{$entityId}">
    <md:SPSSODescriptor AuthnRequestsSigned="false" WantAssertionsSigned="true" protocolSupportEnumeration="urn:oasis:names:tc:SAML:2.0:protocol">
        <md:NameIDFormat>urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress</md:NameIDFormat>
        <md:AssertionConsumerService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST" Location="{$acsUrl}" index="1"/>
    </md:SPSSODescriptor>
</md:EntityDescriptor>
XML;

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    protected function authorizeTenantAccess(SsoProvider $provider): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $provider->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
