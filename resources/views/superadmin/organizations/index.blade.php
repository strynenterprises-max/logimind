<x-app-layout>

{{-- ══════════════════════════════════════════════════════════════════
     ENTERPRISE CARRIER TENANTS & PROVISIONING — LOGIMIND TMS
══════════════════════════════════════════════════════════════════ --}}

<style>
    .carrier-card { transition: transform 0.18s cubic-bezier(.4,0,.2,1), box-shadow 0.18s ease; }
    .carrier-card:hover { transform: translateY(-2px); box-shadow: 0 8px 30px -6px rgba(16,28,44,.12); }
    .glass-dark { background: linear-gradient(135deg,#101C2C 0%,#162540 60%,#1a2f50 100%); }
    .section-rule::before { content:''; display:inline-block; width:3px; height:14px; background:linear-gradient(to bottom,#F28C28,#f5a84e); border-radius:9px; margin-right:8px; vertical-align:middle; }
</style>

<div class="space-y-0" x-data="{
    provisionModalOpen: false,
    breakGlassModalOpen: false,
    inspectModalOpen: false,
    targetOrgId: '',
    targetOrgName: '',
    inspectOrg: {},
    generatePassword() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%&*';
        let pass = '';
        for (let i = 0; i < 14; i++) {
            pass += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById('owner_password_input').value = pass;
    }
}">

    {{-- ═══════════════════════════════════════════════════════════════
         EXECUTIVE HEADER BANNER
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="glass-dark px-6 pt-6 pb-6 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            {{-- Brand & Breadcrumbs --}}
            <div class="flex items-center gap-4">
                <div class="relative">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#F28C28] to-[#e07d1f] flex items-center justify-center shadow-lg shadow-orange-950/30">
                        <i class="fa-solid fa-building-flag text-white text-lg"></i>
                    </div>
                    <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-emerald-400 border-2 border-[#101C2C]"></span>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-xs font-semibold text-white/50 mb-1">
                        <span>Platform Governance</span>
                        <span class="text-white/30">/</span>
                        <span class="text-[#F28C28] font-bold">Carrier Workspaces</span>
                    </div>
                    <h1 class="text-xl font-black text-white tracking-tight leading-none">Carrier Tenants &amp; Provisioning</h1>
                    <p class="text-xs text-white/50 mt-1 font-medium">Multi-tenant isolation boundaries, operating authority registry, and emergency break-glass controls</p>
                </div>
            </div>

            {{-- Action Controls --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('superadmin.dashboard') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-white/80 hover:bg-white/10 hover:text-white transition backdrop-blur-sm">
                    <i class="fa-solid fa-gauge-high text-white/50 text-[11px]"></i> Command Center
                </a>

                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-white/80 hover:bg-white/10 hover:text-white transition backdrop-blur-sm"
                   title="Export registry to CSV">
                    <i class="fa-solid fa-cloud-arrow-down text-white/50 text-[11px]"></i> Export CSV
                </a>

                <button type="button"
                    @click="provisionModalOpen = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] px-4 py-2 text-xs font-bold text-white shadow-lg shadow-orange-900/30 hover:bg-[#e07d1f] transition">
                    <i class="fa-solid fa-plus text-[11px]"></i> Provision Carrier
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         MAIN BODY CONTENT
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-[#F5F6F8] min-h-screen p-6 space-y-6">

        {{-- ── SECTION 1: EXECUTIVE KPI METRIC CARDS ─────────────────── --}}
        <div>
            <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500 mb-3">Workspace Metrics</p>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                
                {{-- Total Tenants --}}
                <div class="carrier-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-[#101C2C]/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#101C2C] to-[#1e3550] flex items-center justify-center text-white shadow-sm">
                            <i class="fa-solid fa-building-flag text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Registry</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($metrics['total']) }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Carrier Tenants</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                        <i class="fa-solid fa-circle-check text-emerald-500 text-[9px]"></i>
                        {{ $metrics['active'] }} active workspaces
                    </p>
                </div>

                {{-- Active Rate --}}
                <div class="carrier-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-emerald-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center text-white shadow-sm shadow-emerald-200">
                            <i class="fa-solid fa-shield-halved text-sm"></i>
                        </div>
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> ONLINE
                        </span>
                    </div>
                    @php
                        $activePct = $metrics['total'] > 0 ? round(($metrics['active'] / $metrics['total']) * 100) : 100;
                    @endphp
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ $activePct }}%</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Operational Health</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        {{ $metrics['suspended'] }} suspended · {{ $metrics['trial'] }} in trial
                    </p>
                </div>

                {{-- Cross-Tenant Users --}}
                <div class="carrier-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-blue-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white shadow-sm shadow-blue-200">
                            <i class="fa-solid fa-users text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Identities</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($metrics['total_users']) }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Multi-Tenant Users</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                        <i class="fa-solid fa-user-shield text-indigo-400 text-[9px]"></i>
                        Scoped per tenant database
                    </p>
                </div>

                {{-- USDOT / Authority Verified --}}
                <div class="carrier-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-[#F28C28]/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#F28C28] to-[#e07d1f] flex items-center justify-center text-white shadow-sm shadow-orange-200">
                            <i class="fa-solid fa-stamp text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-orange-700 bg-orange-50 border border-orange-100 px-2 py-0.5 rounded-full uppercase tracking-wider">DOT / MC</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($metrics['with_dot']) }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Authority Registered</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">FMCSA-ready regulatory profiles</p>
                </div>

            </div>
        </div>

        {{-- ── SECTION 2: COMMAND & FILTER TOOLBAR ────────────────────── --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-sm">
            <form method="GET" action="{{ route('superadmin.organizations.index') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                
                {{-- Status Pills --}}
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
                    @php
                        $curStatus = request('status', 'all');
                        $statusTabs = [
                            ['key' => 'all',       'label' => 'All Carriers', 'count' => $metrics['total']],
                            ['key' => 'active',    'label' => 'Active',       'count' => $metrics['active']],
                            ['key' => 'trial',     'label' => 'Trial',        'count' => $metrics['trial']],
                            ['key' => 'suspended', 'label' => 'Suspended',    'count' => $metrics['suspended']],
                        ];
                    @endphp

                    @foreach($statusTabs as $tab)
                        <a href="{{ request()->fullUrlWithQuery(['status' => $tab['key'], 'page' => 1]) }}"
                           class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition {{ $curStatus === $tab['key'] ? 'bg-[#101C2C] text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/70' }}">
                            <span>{{ $tab['label'] }}</span>
                            <span class="rounded-full px-1.5 py-0.2 text-[10px] font-extrabold {{ $curStatus === $tab['key'] ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                                {{ $tab['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>

                {{-- Search & Sort Group --}}
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    
                    {{-- Search Input --}}
                    <div class="relative min-w-[260px]">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}"
                            placeholder="Search by name, slug, DOT, MC..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-9 pr-8 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#F28C28] focus:bg-white focus:outline-none transition"
                        >
                        @if(request('search'))
                            <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </a>
                        @endif
                    </div>

                    {{-- Sort Dropdown --}}
                    <div class="relative">
                        <select 
                            name="sort" 
                            onchange="this.form.submit()"
                            class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-700 focus:border-[#F28C28] focus:bg-white focus:outline-none transition"
                        >
                            <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Sort: Newest First</option>
                            <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Sort: Oldest First</option>
                            <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Sort: Name (A-Z)</option>
                            <option value="name_desc" {{ request('sort') === 'name_desc' ? 'selected' : '' }}>Sort: Name (Z-A)</option>
                            <option value="users_desc" {{ request('sort') === 'users_desc' ? 'selected' : '' }}>Sort: Most Users</option>
                        </select>
                    </div>

                    {{-- Hidden status carry-over --}}
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif

                    <button type="submit" class="rounded-xl bg-slate-800 px-3.5 py-2 text-xs font-bold text-white hover:bg-slate-900 transition">
                        Filter
                    </button>

                    @if(request('search') || (request('status') && request('status') !== 'all') || request('sort'))
                        <a href="{{ route('superadmin.organizations.index') }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-slate-50 transition text-center" title="Reset all filters">
                            <i class="fa-solid fa-arrow-rotate-left text-[10px]"></i>
                        </a>
                    @endif
                </div>

            </form>
        </div>

        {{-- ── SECTION 3: CARRIER ORGANIZATIONS TABLE ───────────────── --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-4 rounded-full bg-[#F28C28] inline-block"></span>
                    <h2 class="text-sm font-bold text-slate-900">Provisioned Carrier Registry</h2>
                    <span class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">
                        {{ $organizations->total() }} Records
                    </span>
                </div>
                <div class="text-[11px] text-slate-400">
                    Showing {{ $organizations->firstItem() ?? 0 }} to {{ $organizations->lastItem() ?? 0 }}
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-xs">
                    <thead>
                        <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-widest text-left bg-slate-50/80 border-b border-slate-100">
                            <th class="px-6 py-3.5">Carrier Workspace</th>
                            <th class="px-6 py-3.5">Authority (DOT / MC)</th>
                            <th class="px-6 py-3.5">HQ Location</th>
                            <th class="px-6 py-3.5">Scale &amp; Fleet</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5">Provisioned</th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($organizations as $org)
                            <tr class="group hover:bg-slate-50/60 transition">
                                
                                {{-- Carrier / Workspace --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#101C2C] to-[#1e3550] text-white flex items-center justify-center text-sm font-black shadow-sm shrink-0">
                                            {{ substr($org->name, 0, 1) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <p class="font-bold text-slate-900 text-xs truncate max-w-[220px]">{{ $org->name }}</p>
                                                <span class="font-mono text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 shrink-0">
                                                    {{ $org->slug }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-2">
                                                <span>{{ $org->email ?? 'No email configured' }}</span>
                                                @if($org->phone)
                                                    <span class="text-slate-300">·</span>
                                                    <span>{{ $org->phone }}</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- USDOT / MC --}}
                                <td class="px-6 py-4">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[10px] font-bold text-slate-400 uppercase">DOT:</span>
                                            <span class="font-mono font-semibold text-slate-800">{{ $org->dot_number ?? '—' }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-[10px] font-bold text-slate-400 uppercase">MC:</span>
                                            <span class="font-mono text-slate-600">{{ $org->mc_number ?? '—' }}</span>
                                        </div>
                                    </div>
                                </td>

                                {{-- HQ Location --}}
                                <td class="px-6 py-4">
                                    @if($org->city || $org->state)
                                        <p class="text-slate-700 font-medium">{{ $org->city ? $org->city.', ' : '' }}{{ $org->state }}</p>
                                        <p class="text-[10px] text-slate-400 uppercase tracking-wider">{{ $org->country ?? 'USA' }}</p>
                                    @else
                                        <span class="text-slate-400 italic">Not specified</span>
                                    @endif
                                </td>

                                {{-- Scale & Fleet Count --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700" title="Provisioned Users">
                                            <i class="fa-solid fa-users text-[10px] text-blue-500"></i>
                                            {{ $org->users_count }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700" title="Connected Trucks">
                                            <i class="fa-solid fa-truck text-[10px] text-[#F28C28]"></i>
                                            {{ $org->trucks_count }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700" title="Active Loads">
                                            <i class="fa-solid fa-clipboard-check text-[10px] text-emerald-500"></i>
                                            {{ $org->loads_count }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td class="px-6 py-4">
                                    @php
                                        $st = $org->status ?? 'active';
                                        $statusConfig = [
                                            'active'    => ['bg' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500'],
                                            'trial'     => ['bg' => 'bg-blue-50 text-blue-700 border-blue-200',          'dot' => 'bg-blue-500'],
                                            'suspended' => ['bg' => 'bg-red-50 text-red-700 border-red-200',            'dot' => 'bg-red-500'],
                                        ];
                                        $cfg = $statusConfig[$st] ?? $statusConfig['active'];
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $cfg['bg'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $cfg['dot'] }} {{ $st === 'active' ? 'animate-pulse' : '' }}"></span>
                                        {{ ucfirst($st) }}
                                    </span>
                                </td>

                                {{-- Provisioned Date --}}
                                <td class="px-6 py-4 text-slate-500">
                                    <p class="font-medium text-slate-700">{{ $org->created_at->format('M d, Y') }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $org->created_at->diffForHumans() }}</p>
                                </td>

                                {{-- Action Buttons --}}
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        
                                        {{-- Inspector Button --}}
                                        <button 
                                            type="button" 
                                            @click="inspectOrg = {
                                                id: '{{ $org->id }}',
                                                name: '{{ addslashes($org->name) }}',
                                                slug: '{{ $org->slug }}',
                                                status: '{{ $org->status }}',
                                                dot: '{{ $org->dot_number ?? '—' }}',
                                                mc: '{{ $org->mc_number ?? '—' }}',
                                                email: '{{ $org->email ?? '—' }}',
                                                phone: '{{ $org->phone ?? '—' }}',
                                                city: '{{ $org->city ?? '—' }}',
                                                state: '{{ $org->state ?? '—' }}',
                                                address: '{{ $org->address_line1 ?? '—' }}',
                                                users: '{{ $org->users_count }}',
                                                trucks: '{{ $org->trucks_count }}',
                                                loads: '{{ $org->loads_count }}',
                                                created: '{{ $org->created_at->format('M d, Y · H:i') }}',
                                                cost_per_mile: '{{ $org->settings?->cost_per_mile ?? '2.10' }}',
                                                min_margin: '{{ $org->settings?->min_margin_percentage ?? '15.00' }}',
                                                timezone: '{{ $org->settings?->timezone ?? 'America/New_York' }}'
                                            }; inspectModalOpen = true"
                                            class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-[#101C2C] hover:text-[#101C2C] transition shadow-2xs"
                                            title="Inspect Tenant Scope"
                                        >
                                            <i class="fa-solid fa-magnifying-glass text-[10px] text-slate-400"></i>
                                            <span>Inspect</span>
                                        </button>

                                        {{-- Break Glass Button --}}
                                        <button 
                                            type="button" 
                                            @click="targetOrgId = '{{ $org->id }}'; targetOrgName = '{{ addslashes($org->name) }}'; breakGlassModalOpen = true"
                                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-gradient-to-br from-amber-50 to-orange-50 px-3 py-1.5 text-xs font-bold text-amber-800 hover:border-amber-400 hover:shadow-sm transition"
                                            title="Emergency audited session"
                                        >
                                            <i class="fa-solid fa-user-shield text-[11px] text-amber-600"></i>
                                            <span>Break-Glass</span>
                                        </button>

                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-16 text-center">
                                    <div class="inline-flex flex-col items-center gap-3">
                                        <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                                            <i class="fa-solid fa-building-flag text-2xl"></i>
                                        </div>
                                        <p class="font-bold text-slate-700 text-sm">No carrier tenants found</p>
                                        <p class="text-xs text-slate-400 max-w-sm">No tenant organizations match your search or filter criteria. Clear filters or provision a new carrier workspace.</p>
                                        <div class="flex items-center gap-2 mt-2">
                                            @if(request('search') || request('status'))
                                                <a href="{{ route('superadmin.organizations.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                                                    Clear All Filters
                                                </a>
                                            @endif
                                            <button type="button" @click="provisionModalOpen = true" class="rounded-xl bg-[#F28C28] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#e07d1f] transition">
                                                + Provision Carrier
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination footer --}}
            @if($organizations->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $organizations->links() }}
                </div>
            @endif
        </div>

    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         MODAL 1: PROVISION CARRIER TENANT (ENTERPRISE WIZARD)
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="provisionModalOpen" x-cloak class="relative z-50">
        <div class="fixed inset-0 bg-[#101C2C]/70 backdrop-blur-xs" @click="provisionModalOpen = false"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto p-4 sm:p-6 md:p-10 flex items-center justify-center">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl overflow-hidden ring-1 ring-black/5" @click.away="provisionModalOpen = false">
                
                {{-- Modal Header Banner --}}
                <div class="glass-dark px-6 py-5 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#F28C28] flex items-center justify-center text-white shadow-sm">
                            <i class="fa-solid fa-truck-ramp-box text-sm"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-black text-white">Provision Carrier Tenant Workspace</h2>
                            <p class="text-xs text-white/50 mt-0.5">Initializes tenant schema partition, operational settings &amp; owner identity</p>
                        </div>
                    </div>
                    <button type="button" @click="provisionModalOpen = false" class="text-white/50 hover:text-white p-1 rounded-lg transition">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                {{-- Provisioning Form --}}
                <form action="{{ route('superadmin.organizations.store') }}" method="POST" class="p-6 space-y-6">
                    @csrf

                    {{-- Step 1: Corporate Profile --}}
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            <span class="w-5 h-5 rounded-full bg-[#F28C28]/15 text-[#F28C28] font-black text-[11px] flex items-center justify-center">1</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Carrier Corporate Profile</h3>
                        </div>

                        <div class="space-y-3.5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Legal Company / Carrier Name <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="fa-solid fa-building absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                    <input 
                                        type="text" 
                                        name="name" 
                                        required 
                                        class="w-full rounded-xl border border-slate-300 pl-9 pr-3 py-2.5 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                        placeholder="e.g. Apex Global Freight Lines Inc."
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        USDOT Number
                                    </label>
                                    <input 
                                        type="text" 
                                        name="dot_number" 
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                        placeholder="e.g. 1234567"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        MC / FF Authority Number
                                    </label>
                                    <input 
                                        type="text" 
                                        name="mc_number" 
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                        placeholder="e.g. MC-987654"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Corporate Dispatch Email</label>
                                    <input 
                                        type="email" 
                                        name="email" 
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                        placeholder="dispatch@carrier.com"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Primary Phone</label>
                                    <input 
                                        type="text" 
                                        name="phone" 
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                        placeholder="+1 (800) 555-0199"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Physical HQ Location --}}
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="w-5 h-5 rounded-full bg-[#101C2C]/10 text-[#101C2C] font-black text-[11px] flex items-center justify-center">2</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Headquarters Address</h3>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-3">
                                <input 
                                    type="text" 
                                    name="address_line1" 
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                    placeholder="Street Address (e.g. 100 Transport Plaza)"
                                >
                            </div>
                            <div>
                                <input 
                                    type="text" 
                                    name="city" 
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                    placeholder="City (e.g. Chicago)"
                                >
                            </div>
                            <div>
                                <input 
                                    type="text" 
                                    name="state" 
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                    placeholder="State (e.g. IL)"
                                >
                            </div>
                            <div>
                                <input 
                                    type="text" 
                                    name="postal_code" 
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                    placeholder="ZIP (e.g. 60601)"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Owner Account Identity --}}
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-blue-500/15 text-blue-600 font-black text-[11px] flex items-center justify-center">3</span>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Primary Tenant Owner Account</h3>
                            </div>
                            <span class="text-[10px] text-slate-400 font-mono">Role: org_owner</span>
                        </div>

                        <div class="space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Owner First Name <span class="text-red-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="owner_first_name" 
                                        required 
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                        placeholder="Alex"
                                    >
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                        Owner Last Name <span class="text-red-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="owner_last_name" 
                                        required 
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                        placeholder="Owner"
                                    >
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Owner Work Email (Unique Login) <span class="text-red-500">*</span>
                                </label>
                                <input 
                                    type="email" 
                                    name="owner_email" 
                                    required 
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                    placeholder="owner@carrier.com"
                                >
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                        Initial Password (Optional)
                                    </label>
                                    <button type="button" @click="generatePassword()" class="text-[11px] font-bold text-[#F28C28] hover:underline">
                                        <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i> Auto-Generate
                                    </button>
                                </div>
                                <input 
                                    type="text" 
                                    id="owner_password_input"
                                    name="owner_password" 
                                    class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono text-slate-800 focus:border-[#F28C28] focus:outline-none" 
                                    placeholder="Leave blank for secure auto-generation"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button 
                            type="button" 
                            @click="provisionModalOpen = false" 
                            class="rounded-xl border border-slate-300 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Cancel
                        </button>
                        <button 
                            type="submit" 
                            class="rounded-xl bg-gradient-to-r from-[#101C2C] to-[#1e3550] px-5 py-2.5 text-xs font-bold text-white shadow-lg hover:opacity-95 transition"
                        >
                            <i class="fa-solid fa-plus text-[#F28C28] mr-1.5"></i> Provision Tenant
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         MODAL 2: CARRIER INSPECTOR / SCOPE DRAWER
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="inspectModalOpen" x-cloak class="relative z-50">
        <div class="fixed inset-0 bg-[#101C2C]/70 backdrop-blur-xs" @click="inspectModalOpen = false"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto p-4 sm:p-6 md:p-12 flex items-center justify-center">
            <div class="w-full max-w-xl rounded-2xl bg-white shadow-2xl overflow-hidden ring-1 ring-black/5" @click.away="inspectModalOpen = false">
                
                {{-- Modal Header --}}
                <div class="glass-dark px-6 py-5 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#101C2C] to-[#1e3550] text-white flex items-center justify-center font-black text-sm shadow-sm">
                            <span x-text="inspectOrg.name ? inspectOrg.name.charAt(0) : 'C'"></span>
                        </div>
                        <div>
                            <h2 class="text-base font-black text-white" x-text="inspectOrg.name"></h2>
                            <p class="text-xs text-white/50 font-mono mt-0.5">Partition ID: <span x-text="inspectOrg.id"></span></p>
                        </div>
                    </div>
                    <button type="button" @click="inspectModalOpen = false" class="text-white/50 hover:text-white p-1 rounded-lg transition">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <div class="p-6 space-y-5">
                    
                    {{-- Summary Pills --}}
                    <div class="grid grid-cols-3 gap-3">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-center">
                            <i class="fa-solid fa-users text-blue-500 text-xs mb-1 block"></i>
                            <p class="text-lg font-black text-slate-900" x-text="inspectOrg.users"></p>
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Users</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-center">
                            <i class="fa-solid fa-truck text-[#F28C28] text-xs mb-1 block"></i>
                            <p class="text-lg font-black text-slate-900" x-text="inspectOrg.trucks"></p>
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Power Units</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-center">
                            <i class="fa-solid fa-clipboard-check text-emerald-500 text-xs mb-1 block"></i>
                            <p class="text-lg font-black text-slate-900" x-text="inspectOrg.loads"></p>
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Loads</p>
                        </div>
                    </div>

                    {{-- Carrier Info List --}}
                    <div class="rounded-xl border border-slate-100 divide-y divide-slate-100 text-xs">
                        <div class="flex items-center justify-between p-3">
                            <span class="text-slate-400 font-medium">Tenant Slug</span>
                            <span class="font-mono font-bold text-slate-800" x-text="inspectOrg.slug"></span>
                        </div>
                        <div class="flex items-center justify-between p-3">
                            <span class="text-slate-400 font-medium">USDOT / MC Number</span>
                            <span class="font-mono text-slate-700" x-text="`${inspectOrg.dot} / ${inspectOrg.mc}`"></span>
                        </div>
                        <div class="flex items-center justify-between p-3">
                            <span class="text-slate-400 font-medium">Contact Email</span>
                            <span class="text-slate-800 font-medium" x-text="inspectOrg.email"></span>
                        </div>
                        <div class="flex items-center justify-between p-3">
                            <span class="text-slate-400 font-medium">Headquarters</span>
                            <span class="text-slate-800 font-medium" x-text="`${inspectOrg.city}, ${inspectOrg.state}`"></span>
                        </div>
                        <div class="flex items-center justify-between p-3">
                            <span class="text-slate-400 font-medium">Cost / Mile &amp; Margin</span>
                            <span class="text-slate-800 font-bold" x-text="`$${inspectOrg.cost_per_mile}/mi · ${inspectOrg.min_margin}% min`"></span>
                        </div>
                        <div class="flex items-center justify-between p-3">
                            <span class="text-slate-400 font-medium">Timezone</span>
                            <span class="text-slate-700 font-mono" x-text="inspectOrg.timezone"></span>
                        </div>
                        <div class="flex items-center justify-between p-3">
                            <span class="text-slate-400 font-medium">Provisioned At</span>
                            <span class="text-slate-700" x-text="inspectOrg.created"></span>
                        </div>
                    </div>

                    {{-- Footer Action Buttons --}}
                    <div class="flex items-center justify-between pt-2">
                        <button 
                            type="button" 
                            @click="inspectModalOpen = false" 
                            class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Close
                        </button>
                        <button 
                            type="button" 
                            @click="targetOrgId = inspectOrg.id; targetOrgName = inspectOrg.name; inspectModalOpen = false; breakGlassModalOpen = true"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700 transition shadow-sm"
                        >
                            <i class="fa-solid fa-user-shield text-[11px]"></i> Launch Break-Glass
                        </button>
                    </div>

                </div>

            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         MODAL 3: BREAK-GLASS AUDITED IMPERSONATION
    ═══════════════════════════════════════════════════════════════ --}}
    <div x-show="breakGlassModalOpen" x-cloak class="relative z-50">
        <div class="fixed inset-0 bg-[#101C2C]/70 backdrop-blur-xs" @click="breakGlassModalOpen = false"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto p-4 sm:p-6 md:p-16 flex items-center justify-center">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden ring-1 ring-black/5" @click.away="breakGlassModalOpen = false">
                
                {{-- Header --}}
                <div class="glass-dark px-6 py-5 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/20 border border-amber-400/30 flex items-center justify-center text-amber-400 shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation text-base animate-pulse"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-black text-white">Initiate Break-Glass Impersonation</h2>
                        <p class="text-xs text-white/50 mt-0.5">Time-boxed emergency support session with cryptographic audit log</p>
                    </div>
                </div>

                {{-- Security Warning Box --}}
                <div class="p-6 space-y-4">
                    <div class="rounded-xl bg-amber-50 border border-amber-200/80 p-4 text-xs text-amber-900 leading-relaxed">
                        <div class="flex items-center gap-2 font-bold mb-1">
                            <i class="fa-solid fa-shield-cat text-amber-600"></i>
                            <span>Target Tenant Workspace: <span x-text="targetOrgName" class="underline"></span></span>
                        </div>
                        <p class="text-[11px] text-amber-800">
                            You will enter this tenant's isolated environment under your SuperAdmin identity. All queries, mutations, exports, and document views are recorded directly on the platform audit ledger.
                        </p>
                    </div>

                    <form action="{{ route('superadmin.break_glass.start') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="organization_id" :value="targetOrgId">

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Formal Business Justification <span class="text-red-500">*</span>
                            </label>
                            <textarea 
                                name="reason" 
                                rows="3" 
                                required 
                                class="w-full rounded-xl border border-slate-300 p-3 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none resize-none" 
                                placeholder="e.g. Investigating EDI 204 load tender dispatch rejection for customer support ticket #INC-9481..."
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Session Duration (Minutes, Max 120)
                            </label>
                            <input 
                                type="number" 
                                name="duration_minutes" 
                                value="60" 
                                min="15" 
                                max="120" 
                                required 
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-800 focus:border-[#F28C28] focus:outline-none"
                            >
                            <p class="text-[10px] text-slate-400 mt-1">Session expires automatically after the specified time limit.</p>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                            <button 
                                type="button" 
                                @click="breakGlassModalOpen = false" 
                                class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                            >
                                Cancel
                            </button>
                            <button 
                                type="submit" 
                                class="rounded-xl bg-gradient-to-r from-amber-600 to-orange-600 px-5 py-2 text-xs font-bold text-white hover:opacity-95 transition shadow-lg shadow-amber-900/20"
                            >
                                <i class="fa-solid fa-user-shield mr-1.5"></i> Acknowledge &amp; Impersonate
                            </button>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>

</div>

</x-app-layout>
