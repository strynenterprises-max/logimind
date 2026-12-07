<x-app-layout>
    <div class="space-y-6" x-data="{ ssoModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.automation.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Automation Rules</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Enterprise SSO &amp; Identity Federation</h1>
                <p class="mt-1 text-sm text-slate-500">
                    SAML 2.0 and OIDC federation for enterprise accounts (Okta, Microsoft Azure AD / Entra ID, Google Workspace, PingIdentity).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <button type="button" @click="ssoModal = true" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Configure SSO Provider
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Providers Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Configured Enterprise Identity Providers</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Provider Name</th>
                            <th class="px-6 py-4">Protocol</th>
                            <th class="px-6 py-4">Domain Mapped</th>
                            <th class="px-6 py-4">SAML Entity ID</th>
                            <th class="px-6 py-4">Mandatory SSO</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">SP Metadata / Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($providers as $prov)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-bold text-slate-900">
                                    {{ $prov->provider_name }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs uppercase font-semibold text-indigo-700">
                                    {{ $prov->protocol }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-800">
                                    &#64;{{ $prov->email_domain }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-600 max-w-xs truncate">
                                    {{ $prov->entity_id }}
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold">
                                    @if($prov->enforce_sso)
                                        <span class="text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">Enforced</span>
                                    @else
                                        <span class="text-slate-400">Optional</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $prov->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                                        {{ $prov->is_active ? 'Active' : 'Disabled' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('sso.metadata', $prov) }}" target="_blank" class="rounded bg-slate-100 border border-slate-300 px-2.5 py-1 text-xs font-mono font-semibold text-slate-700 hover:bg-slate-200">
                                        SP XML &rarr;
                                    </a>
                                    <form action="{{ route('admin.sso.destroy', $prov) }}" method="POST" class="inline" onsubmit="return confirm('Remove this SSO provider configuration?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                    No enterprise SSO identity providers configured. Click above to connect Okta or Azure AD.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($providers->hasPages())
                <div class="border-t border-slate-100 p-3">
                    {{ $providers->links() }}
                </div>
            @endif
        </div>

        <!-- Add SSO Provider Modal -->
        <div x-show="ssoModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="ssoModal = false">
                <h3 class="text-base font-bold text-slate-900">Connect Enterprise Identity Provider</h3>
                <form action="{{ route('admin.sso.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Provider Name *</label>
                            <input type="text" name="provider_name" required placeholder="e.g. Okta Enterprise" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Corporate Email Domain *</label>
                            <input type="text" name="email_domain" required placeholder="acme.com" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">IdP Entity ID / Issuer URI *</label>
                        <input type="text" name="entity_id" required placeholder="http://www.okta.com/exk1234567" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Single Sign-On (SSO) URL *</label>
                        <input type="url" name="sso_url" required placeholder="https://acme.okta.com/app/acme_tms/sso/saml" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">x509 Public Certificate (Optional)</label>
                        <textarea name="x509_certificate" rows="3" placeholder="-----BEGIN CERTIFICATE----- ... -----END CERTIFICATE-----" class="w-full rounded-xl border-slate-300 text-xs font-mono"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Protocol</label>
                            <select name="protocol" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="saml2" selected>SAML 2.0</option>
                                <option value="oidc">OpenID Connect (OIDC)</option>
                            </select>
                        </div>
                        <div class="pt-5">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="enforce_sso" value="1" class="rounded border-slate-300 text-indigo-600">
                                <span class="text-xs font-semibold text-slate-700">Enforce Mandatory SSO</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="ssoModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Save Identity Provider</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
