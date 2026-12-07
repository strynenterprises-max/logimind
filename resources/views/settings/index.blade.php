<x-app-layout>
    <div class="space-y-6" x-data="{
        costPerMile: {{ (float) old('cost_per_mile', $organization->settings?->cost_per_mile ?? 2.10) }},
        minMargin: {{ (float) old('min_margin_percentage', $organization->settings?->min_margin_percentage ?? 15.00) }},
        sampleMiles: 500,

        get floorPerMile() {
            const cpm = parseFloat(this.costPerMile) || 0;
            const margin = parseFloat(this.minMargin) || 0;
            return cpm * (1 + (margin / 100));
        },
        get sampleFloorTotal() {
            const miles = parseFloat(this.sampleMiles) || 0;
            return miles * this.floorPerMile;
        }
    }">
        <!-- Enterprise Dark Header Banner -->
        <div class="relative overflow-hidden rounded-2xl bg-[#101C2C] p-6 lg:p-8 text-white shadow-xl border border-slate-800">
            <!-- Background Decorative Glow -->
            <div class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-1/4 -bottom-24 h-64 w-64 rounded-full bg-[#F28C28]/10 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <!-- Breadcrumbs & Status -->
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400 mb-2">
                        <span>{{ $isSuperAdmin ? 'Platform Administration' : 'Organization Governance' }}</span>
                        <span class="text-slate-600">/</span>
                        <span class="text-slate-200">System &amp; Carrier Settings</span>
                        <span class="ml-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            AUDIT-LOGGED CONFIGURATION
                        </span>
                    </div>

                    <h1 class="text-2xl lg:text-3xl font-black tracking-tight text-white flex items-center gap-3">
                        <i class="fa-solid fa-sliders text-[#F28C28]"></i>
                        Enterprise System &amp; Carrier Settings
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Configure carrier legal &amp; DOT/MC identity, AI autonomous negotiation operating floor thresholds, POD verification gates, and billing approval rules.
                    </p>
                </div>

                <!-- Action Controls & SuperAdmin Carrier Switcher -->
                <div class="flex flex-wrap items-center gap-3">
                    @if($isSuperAdmin && $organizations->count() > 0)
                        <form method="GET" action="{{ route('settings.index') }}" class="flex items-center gap-2">
                            <label for="settings_org_select" class="text-xs text-slate-300 font-semibold whitespace-nowrap">Configuring Carrier:</label>
                            <select id="settings_org_select" name="organization_id" onchange="this.form.submit()" class="rounded-xl bg-slate-900/90 border border-slate-700 text-xs text-white px-3 py-2 focus:ring-2 focus:ring-[#F28C28] focus:border-transparent">
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ $organization->id == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <a href="{{ $isSuperAdmin ? route('superadmin.audit_logs') : route('settings.audit_logs') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-slate-200 shadow-sm transition">
                        <i class="fa-solid fa-clock-rotate-left text-indigo-400"></i>
                        <span>Audit Logs</span>
                    </a>

                    <a href="{{ $isSuperAdmin ? route('superadmin.roles.index') : route('admin.roles.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition">
                        <i class="fa-solid fa-user-shield text-[#F28C28]"></i>
                        <span>Roles &amp; Permissions</span>
                    </a>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-bold">
                    &times; Dismiss
                </button>
            </div>
        @endif

        @if(!$canEdit)
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 flex items-center gap-2.5 shadow-sm">
                <i class="fa-solid fa-eye text-amber-600 text-base"></i>
                <span>
                    <strong>Read-Only Audit Mode:</strong> Your role has view-only access to Organization Settings. Contact an Organization Owner or Platform SuperAdmin to modify configuration values.
                </span>
            </div>
        @endif

        <form action="{{ route('settings.update') }}" method="POST" class="space-y-6">
            @csrf
            @if($isSuperAdmin)
                <input type="hidden" name="organization_id" value="{{ $organization->id }}">
            @endif

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Left 2 Columns: Configuration Forms -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Section 1: Carrier Legal & Regulatory Identity -->
                    <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
                        <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#101C2C] text-white text-xs">
                                    <i class="fa-solid fa-building-shield"></i>
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">Carrier Legal &amp; Regulatory Identity</h2>
                                    <p class="text-xs text-slate-500">FMCSA authority numbers, dispatch contact, and operating locale.</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-mono font-semibold text-slate-600">
                                Slug: {{ $organization->slug }}
                            </span>
                        </div>

                        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5 text-xs">
                            <div class="sm:col-span-2">
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Legal Entity Name *</label>
                                <input type="text" name="name" value="{{ old('name', $organization->name) }}" required {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50 disabled:text-slate-500">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">USDOT Number</label>
                                <input type="text" name="dot_number" value="{{ old('dot_number', $organization->dot_number) }}" {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs font-mono shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50 disabled:text-slate-500">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">MC / FF Operating Authority</label>
                                <input type="text" name="mc_number" value="{{ old('mc_number', $organization->mc_number) }}" {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs font-mono shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50 disabled:text-slate-500">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Primary Dispatch Phone</label>
                                <input type="text" name="phone" value="{{ old('phone', $organization->phone) }}" {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50 disabled:text-slate-500">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Billing / Rate Con Email</label>
                                <input type="email" name="email" value="{{ old('email', $organization->email) }}" {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50 disabled:text-slate-500">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Operating Timezone</label>
                                <select name="timezone" {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50 disabled:text-slate-500">
                                    <option value="America/New_York" {{ ($organization->settings?->timezone ?? '') === 'America/New_York' ? 'selected' : '' }}>Eastern Time (US/Canada)</option>
                                    <option value="America/Chicago" {{ ($organization->settings?->timezone ?? '') === 'America/Chicago' ? 'selected' : '' }}>Central Time (US/Canada)</option>
                                    <option value="America/Denver" {{ ($organization->settings?->timezone ?? '') === 'America/Denver' ? 'selected' : '' }}>Mountain Time (US/Canada)</option>
                                    <option value="America/Los_Angeles" {{ ($organization->settings?->timezone ?? '') === 'America/Los_Angeles' ? 'selected' : '' }}>Pacific Time (US/Canada)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Settlement Currency</label>
                                <select name="currency" {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50 disabled:text-slate-500">
                                    <option value="USD" {{ ($organization->settings?->currency ?? 'USD') === 'USD' ? 'selected' : '' }}>USD ($)</option>
                                    <option value="CAD" {{ ($organization->settings?->currency ?? '') === 'CAD' ? 'selected' : '' }}>CAD ($)</option>
                                    <option value="MXN" {{ ($organization->settings?->currency ?? '') === 'MXN' ? 'selected' : '' }}>MXN ($)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: AI Guardrails & Accounting Controls -->
                    <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
                        <div class="p-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#F28C28] text-white text-xs">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold text-slate-900">AI Operating Floor &amp; Accounting Governance</h2>
                                    <p class="text-xs text-slate-500">Deterministic floor rate guardrails and POD-gated invoicing rules.</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                Guardrails Active
                            </span>
                        </div>

                        <div class="p-6 space-y-6 text-xs">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Cost Per Mile Baseline (USD) *</label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-500 font-mono">$</span>
                                        <input type="number" step="0.01" min="0.50" max="10.00" name="cost_per_mile" x-model="costPerMile" required {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 pl-7 text-xs font-mono font-bold shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50">
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-400">All-in equipment, fuel, driver, and insurance baseline per mile.</p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Minimum Target Margin (%) *</label>
                                    <div class="relative">
                                        <input type="number" step="0.5" min="0" max="100" name="min_margin_percentage" x-model="minMargin" required {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 pr-8 text-xs font-mono font-bold shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50">
                                        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-500 font-mono">%</span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-400">AI agents block broker offers below Cost/Mile + Target Margin.</p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Invoice Approval Threshold (USD) *</label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-500 font-mono">$</span>
                                        <input type="number" step="100" min="0" name="invoice_approval_threshold" value="{{ old('invoice_approval_threshold', $organization->settings?->invoice_approval_threshold ?? 5000.00) }}" required {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 pl-7 text-xs font-mono font-bold shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50">
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-400">Invoices exceeding this amount require manager approval.</p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 uppercase tracking-wider mb-1">Default Payment Terms (Days) *</label>
                                    <input type="number" min="0" max="120" name="default_payment_terms_days" value="{{ old('default_payment_terms_days', $organization->settings?->default_payment_terms_days ?? 30) }}" required {{ !$canEdit ? 'disabled' : '' }} class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold shadow-xs focus:border-[#F28C28] focus:ring-[#F28C28] disabled:bg-slate-50">
                                    <p class="mt-1 text-[11px] text-slate-400">Net payment terms applied to new customer invoices (e.g. Net 30).</p>
                                </div>
                            </div>

                            <div class="space-y-3 pt-4 border-t border-slate-100">
                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3.5 hover:bg-slate-50/70 transition cursor-pointer">
                                    <input type="checkbox" name="require_pod_for_invoice" value="1" {{ ($organization->settings?->require_pod_for_invoice ?? true) ? 'checked' : '' }} {{ !$canEdit ? 'disabled' : '' }} class="mt-0.5 rounded text-[#F28C28] focus:ring-[#F28C28]">
                                    <div>
                                        <span class="text-xs font-bold text-slate-900">Enforce Verified POD Gate for Invoicing (BR-006)</span>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Blocks generating invoices for delivered loads until a signed Proof of Delivery is verified (unless customer contract is exempt).</p>
                                    </div>
                                </label>

                                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3.5 hover:bg-slate-50/70 transition cursor-pointer">
                                    <input type="checkbox" name="auto_invoice_on_pod" value="1" {{ ($organization->settings?->auto_invoice_on_pod ?? false) ? 'checked' : '' }} {{ !$canEdit ? 'disabled' : '' }} class="mt-0.5 rounded text-[#F28C28] focus:ring-[#F28C28]">
                                    <div>
                                        <span class="text-xs font-bold text-slate-900">Automated Billing Transition on POD Verification</span>
                                        <p class="text-[11px] text-slate-500 mt-0.5">Automatically advance load status from POD Verified to Ready To Invoice upon document sign-off.</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        @if($canEdit)
                            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                                <span class="text-[11px] text-slate-500">All updates are recorded in the immutable compliance audit trail.</span>
                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] px-6 py-2.5 text-xs font-bold text-white shadow-md transition">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                    <span>Save Configuration</span>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Right Column: Live Simulator & Role Permissions Overview -->
                <div class="space-y-6">
                    <!-- Live AI Floor Rate Simulator -->
                    <div class="rounded-2xl bg-[#101C2C] p-6 text-white shadow-xl border border-slate-800 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#F28C28] text-white text-xs">
                                    <i class="fa-solid fa-calculator"></i>
                                </span>
                                <div>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200">AI Floor Rate Simulator</h3>
                                    <span class="text-[10px] text-slate-400">Live BR-016 preview</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-400 mb-1">Test Lane Distance (Miles)</label>
                                <input type="number" min="50" max="5000" step="50" x-model="sampleMiles" class="w-full rounded-xl bg-slate-900 border border-slate-700 text-white px-3 py-2 text-xs font-mono focus:ring-[#F28C28] focus:border-[#F28C28]">
                            </div>

                            <div class="rounded-xl bg-slate-900/90 border border-slate-800 p-4 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-400">Minimum Floor Rate / Mile:</span>
                                    <span class="font-mono font-bold text-[#F28C28]" x-text="'$' + floorPerMile.toFixed(2) + '/mi'"></span>
                                </div>
                                <div class="flex items-center justify-between border-t border-slate-800 pt-2">
                                    <span class="text-slate-300 font-semibold">Enforced Minimum Quote:</span>
                                    <span class="font-mono font-black text-lg text-emerald-400" x-text="'$' + sampleFloorTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></span>
                                </div>
                            </div>

                            <p class="text-[11px] text-slate-400 leading-relaxed">
                                Any inbound broker offer below <strong class="text-white" x-text="'$' + sampleFloorTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })"></strong> for a <span x-text="sampleMiles"></span>-mile lane will be automatically overridden by Model I.
                            </p>
                        </div>
                    </div>

                    <!-- Role Access & Governance Matrix -->
                    <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-user-lock text-indigo-600"></i>
                                <h3 class="text-sm font-bold text-slate-900">Settings Access by Role</h3>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">RBAC Policy</span>
                        </div>

                        <div class="space-y-2.5 text-xs">
                            @foreach($settingsRoles as $sRole)
                                @php
                                    $hasEdit = $sRole->permissions->contains('slug', 'settings.organization.edit');
                                @endphp
                                <div class="flex items-center justify-between rounded-xl border border-slate-200 p-3 bg-slate-50/50">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $sRole->name }}</div>
                                        <div class="text-[10px] font-mono text-slate-400">{{ $sRole->slug }}</div>
                                    </div>
                                    @if($hasEdit)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">
                                            <i class="fa-solid fa-pen text-[9px]"></i>
                                            View &amp; Edit
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                            <i class="fa-solid fa-eye text-[9px]"></i>
                                            View Only
                                        </span>
                                    @endif
                                </div>
                            @endforeach

                            <div class="rounded-xl border border-dashed border-slate-200 p-3 text-[11px] text-slate-500 flex items-center justify-between">
                                <span>All Other Operational Roles</span>
                                <span class="font-bold text-rose-600">Access Restricted (403)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>