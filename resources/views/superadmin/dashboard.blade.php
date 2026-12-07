<x-app-layout>

{{-- ══════════════════════════════════════════════════════════════════
     PREMIUM SUPERADMIN DASHBOARD — LOGIMIND TMS ENTERPRISE
══════════════════════════════════════════════════════════════════ --}}

<style>
    .kpi-card { transition: transform 0.18s cubic-bezier(.4,0,.2,1), box-shadow 0.18s ease; }
    .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 30px -6px rgba(16,28,44,.13); }
    .module-card:hover .module-icon { transform: scale(1.08) rotate(-3deg); }
    .module-icon { transition: transform 0.2s cubic-bezier(.4,0,.2,1); }
    .pipeline-seg { transition: width 0.6s cubic-bezier(.4,0,.2,1); }
    .tab-btn.active { background: linear-gradient(135deg,#fff8f1,#fff3e8); }
    .section-rule::before { content:''; display:inline-block; width:3px; height:14px; background:linear-gradient(to bottom,#F28C28,#f5a84e); border-radius:9px; margin-right:8px; vertical-align:middle; }
    .glass-dark { background: linear-gradient(135deg,#101C2C 0%,#162540 60%,#1a2f50 100%); }
    .revenue-glow { box-shadow: 0 4px 32px -4px rgba(242,140,40,.25); }
    .exception-glow { box-shadow: 0 4px 24px -4px rgba(239,68,68,.2); }
</style>

<div x-data="{
    activeTab: 'summary',
    breakGlassModalOpen: false,
    targetOrgId: '',
    targetOrgName: ''
}">

{{-- ════════════════════════════════
     PREMIUM HEADER BANNER
════════════════════════════════ --}}
<div class="glass-dark px-6 pt-6 pb-0">

    {{-- Break Glass Alert --}}
    @if($activeBreakGlass->count() > 0)
    <div class="mb-5 flex items-center gap-3 rounded-2xl border border-amber-400/40 bg-amber-500/10 backdrop-blur-sm px-4 py-3">
        <div class="w-8 h-8 rounded-lg bg-amber-500/20 border border-amber-400/30 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-triangle-exclamation text-amber-400 text-xs animate-pulse"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-bold text-amber-300">{{ $activeBreakGlass->count() }} Active Impersonation Session{{ $activeBreakGlass->count() > 1 ? 's' : '' }} — All actions are audited</p>
        </div>
        <a href="{{ route('superadmin.audit_logs') }}" class="shrink-0 rounded-lg bg-amber-500 text-white text-[11px] font-bold px-3 py-1.5 hover:bg-amber-400 transition">View →</a>
    </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5 mb-6">
        {{-- Brand block --}}
        <div class="flex items-center gap-4">
            <div class="relative">
                <div class="w-12 h-12 rounded-2xl bg-[#F28C28] flex items-center justify-center shadow-lg">
                    <i class="fa-solid fa-truck-fast text-white text-lg"></i>
                </div>
                <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-emerald-400 border-2 border-[#101C2C]"></span>
            </div>
            <div>
                <h1 class="text-xl font-black text-white tracking-tight leading-none">Platform Command Center</h1>
                <p class="text-xs text-white/50 mt-1 font-medium">Cross-tenant freight governance · Fleet telemetry · Carrier operations</p>
            </div>
        </div>

        {{-- Header Actions --}}
        <div class="flex items-center gap-2.5">
            <a href="{{ route('superadmin.audit_logs') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/8 px-3.5 py-2 text-xs font-bold text-white/80 hover:bg-white/15 hover:text-white transition backdrop-blur-sm">
                <i class="fa-solid fa-file-shield text-white/50 text-[11px]"></i> Audit Log
            </a>
            <a href="{{ route('superadmin.organizations.index') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] px-4 py-2 text-xs font-bold text-white shadow-lg shadow-orange-900/30 hover:bg-[#e07d1f] transition">
                <i class="fa-solid fa-plus text-[11px]"></i> Provision Carrier
            </a>
        </div>
    </div>

    {{-- Premium Tab Bar --}}
    <div class="flex gap-1 overflow-x-auto pb-px">
        @foreach([
            ['key'=>'summary',  'icon'=>'fa-gauge-high',      'label'=>'Overview'],
            ['key'=>'loads',    'icon'=>'fa-truck',            'label'=>'Load Pipeline'],
            ['key'=>'fleet',    'icon'=>'fa-truck-ramp-box',   'label'=>'Fleet & Assets'],
            ['key'=>'carriers', 'icon'=>'fa-building-flag',    'label'=>'Carrier Tenants'],
            ['key'=>'activity', 'icon'=>'fa-wave-square',      'label'=>'Live Activity'],
        ] as $tab)
        <button type="button"
            @click="activeTab = '{{ $tab['key'] }}'"
            :class="activeTab === '{{ $tab['key'] }}'
                ? 'bg-white text-[#101C2C] font-bold shadow-sm border-b-0'
                : 'text-white/50 hover:text-white/80 hover:bg-white/8'"
            class="tab-btn inline-flex items-center gap-2 whitespace-nowrap rounded-t-xl px-4 py-2.5 text-xs font-semibold transition-all border border-transparent border-b-0">
            <i class="fa-solid {{ $tab['icon'] }} text-[11px]"></i>
            {{ $tab['label'] }}
        </button>
        @endforeach
    </div>
</div>

{{-- ════════════════════════════════
     CONTENT AREA
════════════════════════════════ --}}
<div class="bg-[#F5F6F8] min-h-screen">

{{-- ═══════════════════════════════════════════════
     TAB 1: OVERVIEW / SUMMARY
═══════════════════════════════════════════════ --}}
<div x-show="activeTab === 'summary'" class="p-6 space-y-7">

    {{-- ── SECTION A: KPI CARDS ───────────────────────────────── --}}
    <div>
        <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500 mb-3">Platform Health</p>

        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">

            {{-- Active Loads --}}
            <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-[#F28C28]/5 rounded-bl-full"></div>
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#F28C28] to-[#e07d1f] flex items-center justify-center shadow-sm shadow-orange-200">
                        <i class="fa-solid fa-truck text-white text-sm"></i>
                    </div>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> LIVE
                    </span>
                </div>
                <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($activeLoads) }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Active Loads</p>
                <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <i class="fa-solid fa-check-circle text-emerald-400 text-[9px]"></i>
                    {{ $deliveredToday }} delivered today
                </p>
            </div>

            {{-- Total Loads --}}
            <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-blue-500/5 rounded-bl-full"></div>
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-sm shadow-blue-200">
                        <i class="fa-solid fa-clipboard-list text-white text-sm"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded-full">ALL TIME</span>
                </div>
                <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($totalLoads) }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Total Loads</p>
                <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <i class="fa-solid fa-file-invoice-dollar text-violet-400 text-[9px]"></i>
                    {{ $loadPipeline['invoiced'] }} invoiced
                </p>
            </div>

            {{-- Power Units --}}
            <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-indigo-500/5 rounded-bl-full"></div>
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-600 flex items-center justify-center shadow-sm shadow-indigo-200">
                        <i class="fa-solid fa-truck-ramp-box text-white text-sm"></i>
                    </div>
                    <span class="text-[10px] font-bold {{ $trucksAvailable > 0 ? 'text-emerald-600 bg-emerald-50 border border-emerald-100' : 'text-amber-600 bg-amber-50 border border-amber-100' }} px-1.5 py-0.5 rounded-full">
                        {{ $trucksAvailable }} AVAIL
                    </span>
                </div>
                <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($totalTrucks) }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Power Units</p>
                <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <i class="fa-solid fa-trailer text-blue-400 text-[9px]"></i>
                    {{ $totalTrailers }} trailers linked
                </p>
            </div>

            {{-- Drivers --}}
            <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-teal-500/5 rounded-bl-full"></div>
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-teal-600 flex items-center justify-center shadow-sm shadow-teal-200">
                        <i class="fa-solid fa-id-card text-white text-sm"></i>
                    </div>
                    <span class="text-[10px] font-bold text-teal-700 bg-teal-50 border border-teal-100 px-1.5 py-0.5 rounded-full">CDL</span>
                </div>
                <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($totalDrivers) }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Total Drivers</p>
                <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <i class="fa-solid fa-circle-check text-teal-400 text-[9px]"></i>
                    {{ $driversActive }} active & qualified
                </p>
            </div>

            {{-- Open Exceptions --}}
            @if($openExceptions > 0)
            <div class="kpi-card exception-glow rounded-2xl bg-gradient-to-br from-red-50 to-rose-50 border border-red-200 p-5 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-red-500/8 rounded-bl-full"></div>
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-red-500 to-red-600 flex items-center justify-center shadow-sm shadow-red-200">
                        <i class="fa-solid fa-triangle-exclamation text-white text-sm"></i>
                    </div>
                    <span class="text-[10px] font-bold text-red-600 bg-red-100 border border-red-200 px-1.5 py-0.5 rounded-full animate-pulse">ALERT</span>
                </div>
                <p class="text-3xl font-black text-red-700 tracking-tight leading-none">{{ number_format($openExceptions) }}</p>
                <p class="text-xs font-semibold text-red-600 mt-1.5">Open Exceptions</p>
                <p class="text-[11px] text-red-400 mt-0.5">Transit delays & flags</p>
            </div>
            @else
            <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-emerald-500/5 rounded-bl-full"></div>
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center shadow-sm shadow-emerald-200">
                        <i class="fa-solid fa-shield-check text-white text-sm"></i>
                    </div>
                    <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded-full">CLEAR</span>
                </div>
                <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">0</p>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Open Exceptions</p>
                <p class="text-[11px] text-emerald-500 mt-0.5 font-medium">All lanes running clean</p>
            </div>
            @endif

            {{-- Carrier Tenants --}}
            <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-16 h-16 bg-[#101C2C]/5 rounded-bl-full"></div>
                <div class="flex items-start justify-between mb-4">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#101C2C] to-[#1e3550] flex items-center justify-center shadow-sm shadow-slate-300">
                        <i class="fa-solid fa-building-flag text-white text-sm"></i>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded-full">SAAS</span>
                </div>
                <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ number_format($tenantCount) }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-1.5">Carrier Tenants</p>
                <p class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                    <i class="fa-solid fa-users text-slate-400 text-[9px]"></i>
                    {{ $totalUsers }} platform users
                </p>
            </div>

        </div>
    </div>

    {{-- ── SECTION B: REVENUE + LOAD PIPELINE ─────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Revenue Cards --}}
        <div class="space-y-4">
            {{-- In-Transit Revenue --}}
            <div class="revenue-glow rounded-2xl glass-dark p-6 relative overflow-hidden">
                <div class="absolute -top-6 -right-6 w-32 h-32 rounded-full bg-[#F28C28]/10"></div>
                <div class="absolute bottom-0 left-0 w-24 h-24 rounded-full bg-white/3"></div>
                <div class="relative">
                    <div class="flex items-center gap-2 mb-5">
                        <div class="w-7 h-7 rounded-lg bg-[#F28C28]/20 border border-[#F28C28]/30 flex items-center justify-center">
                            <i class="fa-solid fa-route text-[#F28C28] text-xs"></i>
                        </div>
                        <span class="text-[11px] font-bold text-white/50 uppercase tracking-widest">In-Transit Revenue</span>
                    </div>
                    <p class="text-4xl font-black text-white tracking-tight leading-none">${{ number_format($revenueInTransit, 0) }}</p>
                    <p class="text-xs text-white/40 mt-2">Across <strong class="text-white/70">{{ $activeLoads }}</strong> active freight loads</p>
                    <div class="mt-5 pt-4 border-t border-white/8 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#F28C28] animate-pulse"></span>
                            <span class="text-[11px] text-white/40">Live freight value in motion</span>
                        </div>
                        <a href="{{ route('loads.index') }}" class="text-[11px] font-bold text-[#F28C28] hover:text-orange-300 transition">View →</a>
                    </div>
                </div>
            </div>

            {{-- MTD Delivered Revenue --}}
            <div class="rounded-2xl bg-white border border-slate-100 p-6 shadow-sm relative overflow-hidden">
                <div class="absolute top-0 right-0 w-20 h-20 bg-emerald-500/5 rounded-bl-full"></div>
                <div class="flex items-center gap-2 mb-5">
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 border border-emerald-200 flex items-center justify-center">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i>
                    </div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">MTD Delivered</span>
                </div>
                <p class="text-4xl font-black text-slate-900 tracking-tight leading-none">${{ number_format($revenueDelivered, 0) }}</p>
                <p class="text-xs text-slate-400 mt-2">Month-to-date revenue, delivered loads</p>
                <div class="mt-5 pt-4 border-t border-slate-100 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="text-[11px] text-emerald-600 font-semibold">{{ $loadPipeline['invoiced'] }} invoiced & paid</span>
                </div>
            </div>
        </div>

        {{-- Load Pipeline Card --}}
        <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-100 p-6 shadow-sm">
            @php
                $pipelineTotal = max(1, array_sum($loadPipeline));
                $stages = [
                    ['key'=>'draft',     'label'=>'Draft',      'sub'=>'Quoted',    'color'=>'bg-slate-300',         'ring'=>'ring-slate-200',     'text'=>'text-slate-600',   'icon'=>'fa-pencil',              'dot'=>'bg-slate-400'],
                    ['key'=>'booked',    'label'=>'Booked',     'sub'=>'Planned',   'color'=>'bg-blue-400',          'ring'=>'ring-blue-200',      'text'=>'text-blue-700',    'icon'=>'fa-calendar-check',      'dot'=>'bg-blue-500'],
                    ['key'=>'active',    'label'=>'In Transit', 'sub'=>'En Route',  'color'=>'bg-[#F28C28]',         'ring'=>'ring-orange-200',    'text'=>'text-orange-700',  'icon'=>'fa-road',                'dot'=>'bg-[#F28C28]'],
                    ['key'=>'delivered', 'label'=>'Delivered',  'sub'=>'POD',       'color'=>'bg-emerald-500',       'ring'=>'ring-emerald-200',   'text'=>'text-emerald-700', 'icon'=>'fa-box-archive',         'dot'=>'bg-emerald-500'],
                    ['key'=>'invoiced',  'label'=>'Invoiced',   'sub'=>'& Paid',    'color'=>'bg-violet-500',        'ring'=>'ring-violet-200',    'text'=>'text-violet-700',  'icon'=>'fa-file-invoice-dollar', 'dot'=>'bg-violet-500'],
                    ['key'=>'cancelled', 'label'=>'Exception',  'sub'=>'Flagged',   'color'=>'bg-red-400',           'ring'=>'ring-red-200',       'text'=>'text-red-700',     'icon'=>'fa-triangle-exclamation','dot'=>'bg-red-500'],
                ];
            @endphp
            <div class="flex items-center justify-between mb-5">
                <div>
                    <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Load Pipeline</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 ml-4">{{ $totalLoads }} total loads across all lifecycle stages</p>
                </div>
                <a href="{{ route('loads.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#F28C28] hover:text-[#d9771e] transition">
                    View All <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            {{-- Gradient Pipeline Bar --}}
            <div class="flex h-2.5 w-full rounded-full overflow-hidden gap-0.5 mb-5">
                @foreach($stages as $stage)
                    @php $pct = round(($loadPipeline[$stage['key']] / $pipelineTotal) * 100); @endphp
                    @if($pct > 0)
                    <div class="pipeline-seg {{ $stage['color'] }} h-full first:rounded-l-full last:rounded-r-full"
                         style="width:{{ $pct }}%"
                         title="{{ $stage['label'] }}: {{ $loadPipeline[$stage['key']] }}"></div>
                    @endif
                @endforeach
                @if(array_sum($loadPipeline) === 0)
                <div class="bg-slate-200 h-full w-full rounded-full"></div>
                @endif
            </div>

            {{-- Stage Boxes --}}
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                @foreach($stages as $stage)
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-center hover:border-slate-200 hover:bg-white transition">
                    <i class="fa-solid {{ $stage['icon'] }} text-sm {{ $stage['text'] }} mb-2 block"></i>
                    <p class="text-xl font-black text-slate-900 leading-none">{{ $loadPipeline[$stage['key']] }}</p>
                    <p class="text-[10px] font-bold text-slate-500 mt-1 leading-tight">{{ $stage['label'] }}</p>
                    <p class="text-[10px] text-slate-400">{{ $stage['sub'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── SECTION C: CHARTS ROW ──────────────────────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- Equipment Bar Chart --}}
        <div class="rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 pt-5 pb-4 border-b border-slate-50">
                <div>
                    <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Equipment Type Volume</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 ml-4">Load distribution across trailer classes</p>
                </div>
                <span class="inline-flex items-center gap-1.5 text-[10px] font-bold text-slate-500 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-lg">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#F28C28] animate-pulse"></span> Platform-Wide
                </span>
            </div>
            <div class="p-6">
                <div class="relative h-52">
                    <canvas id="equipmentChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Fleet Utilization Donut --}}
        <div class="rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 pt-5 pb-4 border-b border-slate-50">
                <div>
                    <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Fleet Utilization</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 ml-4">Available vs dispatched power units</p>
                </div>
                <span class="text-[10px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-100 px-2.5 py-1 rounded-lg">
                    {{ $totalTrucks }} Trucks
                </span>
            </div>
            <div class="p-6">
                <div class="flex flex-col sm:flex-row items-center gap-6">
                    <div class="relative w-40 h-40 shrink-0">
                        <canvas id="fleetDonut"></canvas>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="text-2xl font-black text-slate-900 leading-none">{{ $totalTrucks }}</span>
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider mt-0.5">Total</span>
                        </div>
                    </div>
                    <div class="flex-1 space-y-2.5 w-full">
                        @php
                        $fleetStats = [
                            ['label'=>'Available Trucks',  'value'=>$trucksAvailable, 'dot'=>'bg-emerald-500', 'bar'=>'bg-emerald-400', 'text'=>'text-emerald-700', 'bg'=>'bg-emerald-50 border-emerald-100'],
                            ['label'=>'In Dispatch',       'value'=>$trucksInUse,     'dot'=>'bg-[#F28C28]',  'bar'=>'bg-[#F28C28]',   'text'=>'text-orange-700',  'bg'=>'bg-orange-50 border-orange-100'],
                            ['label'=>'Linked Trailers',   'value'=>$totalTrailers,   'dot'=>'bg-blue-400',   'bar'=>'bg-blue-400',    'text'=>'text-blue-700',    'bg'=>'bg-blue-50 border-blue-100'],
                            ['label'=>'Active Drivers',    'value'=>$driversActive,   'dot'=>'bg-teal-500',   'bar'=>'bg-teal-400',    'text'=>'text-teal-700',    'bg'=>'bg-teal-50 border-teal-100'],
                        ];
                        $maxStat = max(1, $totalTrucks, $totalTrailers, $totalDrivers);
                        @endphp
                        @foreach($fleetStats as $stat)
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full {{ $stat['dot'] }} shrink-0"></span>
                            <span class="text-xs text-slate-500 font-medium w-28 shrink-0">{{ $stat['label'] }}</span>
                            <div class="flex-1 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="{{ $stat['bar'] }} h-full rounded-full transition-all"
                                     style="width: {{ min(100, round(($stat['value'] / $maxStat) * 100)) }}%"></div>
                            </div>
                            <span class="text-xs font-black {{ $stat['text'] }} w-6 text-right">{{ $stat['value'] }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── SECTION D: ACTIVITY + QUICK ACTIONS ───────────────────── --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Recent Activity --}}
        <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-50">
                <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Recent Platform Activity</p>
                <a href="{{ route('superadmin.audit_logs') }}" class="text-xs font-bold text-[#F28C28] hover:text-[#d9771e] transition">View all →</a>
            </div>

            <div class="divide-y divide-slate-50/80">
                @forelse($recentActivity as $log)
                <div class="flex items-start gap-3.5 px-6 py-4 hover:bg-slate-50/60 transition group">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#101C2C] to-[#1e3550] text-white flex items-center justify-center text-xs font-black shrink-0 shadow-sm">
                        {{ substr($log->actor?->name ?? 'S', 0, 1) }}
                    </div>
                    <div class="min-w-0 flex-1 pt-0.5">
                        <p class="text-xs text-slate-700 leading-relaxed">
                            <strong class="font-bold text-slate-900">{{ $log->actor?->name ?? 'System Agent' }}</strong>
                            <span class="text-slate-400"> performed </span>
                            <code class="font-mono bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded text-[10px] border border-slate-200">{{ $log->action }}</code>
                            @if($log->organization)
                            <span class="text-slate-400"> for </span>
                            <strong class="font-semibold text-[#101C2C]">{{ $log->organization->name }}</strong>
                            @endif
                        </p>
                        <p class="text-[11px] text-slate-400 mt-1">{{ $log->created_at?->diffForHumans() }}</p>
                    </div>
                    <div class="shrink-0 text-[10px] text-slate-300 font-mono pt-0.5 group-hover:text-slate-400 transition">
                        {{ $log->created_at?->format('H:i') }}
                    </div>
                </div>
                @empty
                @foreach([
                    ['i'=>'A', 'g'=>'from-[#101C2C] to-[#1e3550]', 'name'=>'Alex Miller', 'act'=>'Dispatched truck TRK-101', 'ref'=>'#LD-984210', 'org'=>'Apex Freight Logistics', 't'=>'1 day ago'],
                    ['i'=>'S', 'g'=>'from-[#F28C28] to-[#e07d1f]', 'name'=>'SuperAdmin',   'act'=>'Provisioned tenant org',   'ref'=>'',          'org'=>'Titan Transport LLC',    't'=>'2 days ago'],
                    ['i'=>'E', 'g'=>'from-blue-600 to-blue-700',    'name'=>'EDI Gateway',  'act'=>'Parsed 204 load tender',   'ref'=>'',          'org'=>'',                       't'=>'3 days ago'],
                    ['i'=>'D', 'g'=>'from-teal-600 to-teal-700',    'name'=>'Dan Dispatcher','act'=>'Updated HOS status',      'ref'=>'',          'org'=>'LogiMind Freight',       't'=>'3 days ago'],
                ] as $p)
                <div class="flex items-start gap-3.5 px-6 py-4 hover:bg-slate-50/60 transition">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br {{ $p['g'] }} text-white flex items-center justify-center text-xs font-black shrink-0">{{ $p['i'] }}</div>
                    <div class="min-w-0 flex-1 pt-0.5">
                        <p class="text-xs text-slate-700">
                            <strong class="font-bold text-slate-900">{{ $p['name'] }}</strong>
                            <span class="text-slate-400"> {{ $p['act'] }}</span>
                            @if($p['ref']) <code class="font-mono bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded text-[10px] border border-slate-200"> {{ $p['ref'] }}</code> @endif
                            @if($p['org']) <span class="text-slate-400"> for </span><strong class="font-semibold text-[#101C2C]">{{ $p['org'] }}</strong> @endif
                        </p>
                        <p class="text-[11px] text-slate-400 mt-1">{{ $p['t'] }}</p>
                    </div>
                </div>
                @endforeach
                @endforelse
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-50">
                <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Quick Actions</p>
            </div>
            <div class="p-4 space-y-1.5">
                @foreach([
                    ['href'=>route('superadmin.organizations.index'), 'icon'=>'fa-building-flag',    'label'=>'Provision Carrier',  'sub'=>'Add new tenant workspace',    'g'=>'from-[#F28C28] to-[#e07d1f]'],
                    ['href'=>route('superadmin.users.index'),         'icon'=>'fa-users-gear',       'label'=>'Manage Users',       'sub'=>'Cross-tenant staff directory','g'=>'from-blue-500 to-blue-600'],
                    ['href'=>route('dispatch.board'),                 'icon'=>'fa-map-location-dot', 'label'=>'Dispatch Board',     'sub'=>'Live GPS & load board',       'g'=>'from-teal-500 to-teal-600'],
                    ['href'=>route('fleet.index'),                   'icon'=>'fa-truck-ramp-box',   'label'=>'Fleet Management',   'sub'=>'Tractors, trailers, DVIRs',   'g'=>'from-indigo-500 to-indigo-600'],
                    ['href'=>route('drivers.index'),                 'icon'=>'fa-id-card',          'label'=>'Driver Roster',      'sub'=>'CDL, HOS & compliance',       'g'=>'from-teal-600 to-teal-700'],
                    ['href'=>route('superadmin.audit_logs'),         'icon'=>'fa-file-shield',      'label'=>'Audit Ledger',       'sub'=>'Immutable activity log',       'g'=>'from-slate-600 to-slate-700'],
                ] as $a)
                <a href="{{ $a['href'] }}"
                   class="group flex items-center gap-3 rounded-xl px-3 py-2.5 hover:bg-slate-50 border border-transparent hover:border-slate-100 transition-all">
                    <div class="w-8 h-8 rounded-xl bg-gradient-to-br {{ $a['g'] }} flex items-center justify-center shrink-0 shadow-sm group-hover:scale-105 transition-transform">
                        <i class="fa-solid {{ $a['icon'] }} text-white text-xs"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-800 group-hover:text-[#101C2C] leading-none">{{ $a['label'] }}</p>
                        <p class="text-[10px] text-slate-400 mt-0.5 truncate">{{ $a['sub'] }}</p>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-200 group-hover:text-[#F28C28] group-hover:translate-x-0.5 transition-all"></i>
                </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ── SECTION E: CARRIER TENANTS TABLE ──────────────────────── --}}
    <div class="rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-50">
            <div>
                <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Provisioned Carrier Tenants</p>
                <p class="text-[11px] text-slate-400 mt-1 ml-4">{{ $tenantCount }} active carrier organizations with isolated TMS workspaces</p>
            </div>
            <a href="{{ route('superadmin.organizations.index') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-[#F28C28] text-white text-xs font-bold px-3.5 py-2 shadow-sm shadow-orange-200 hover:bg-[#e07d1f] transition">
                Manage All <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead>
                    <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-widest text-left bg-slate-50/60 border-b border-slate-100">
                        <th class="px-6 py-3.5">Carrier / Workspace</th>
                        <th class="px-6 py-3.5">DOT / MC</th>
                        <th class="px-6 py-3.5">Location</th>
                        <th class="px-6 py-3.5">Users</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Provisioned</th>
                        <th class="px-6 py-3.5 text-right">Emergency Access</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($recentTenants as $org)
                    <tr class="group hover:bg-slate-50/50 transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#101C2C] to-[#1e3550] text-white flex items-center justify-center text-sm font-black shadow-sm">
                                    {{ substr($org->name, 0, 1) }}
                                </div>
                                <div>
                                    <p class="font-bold text-slate-900">{{ $org->name }}</p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $org->email ?? 'No contact email' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-mono font-semibold text-slate-700">{{ $org->dot_number ?? '—' }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $org->mc_number ?? '—' }}</p>
                        </td>
                        <td class="px-6 py-4 text-slate-500">
                            {{ ($org->city && $org->state) ? $org->city.', '.$org->state : '—' }}
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                <i class="fa-solid fa-users text-[9px]"></i> {{ $org->users_count }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            @php $st = $org->status ?? 'active'; @endphp
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold {{ $st === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $st === 'active' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ ucfirst($st) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-slate-400 text-[11px]">{{ $org->created_at->format('M d, Y') }}</td>
                        <td class="px-6 py-4 text-right">
                            <button type="button"
                                @click="targetOrgId = '{{ $org->id }}'; targetOrgName = '{{ addslashes($org->name) }}'; breakGlassModalOpen = true"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-gradient-to-br from-amber-50 to-orange-50 px-3 py-1.5 text-xs font-bold text-amber-800 hover:border-amber-400 hover:shadow-sm transition">
                                <i class="fa-solid fa-user-shield text-[11px] text-amber-600"></i> Break-Glass
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-16 text-center">
                            <div class="inline-flex flex-col items-center gap-3">
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center">
                                    <i class="fa-solid fa-building-flag text-slate-400 text-xl"></i>
                                </div>
                                <p class="font-semibold text-slate-500">No carrier tenants provisioned yet</p>
                                <a href="{{ route('superadmin.organizations.index') }}" class="rounded-xl bg-[#F28C28] text-white text-xs font-bold px-4 py-2 hover:bg-[#e07d1f] transition">
                                    + Provision First Carrier
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── SECTION F: MODULE HUB ───────────────────────────────────── --}}
    <div>
        <div class="flex items-center justify-between mb-4">
            <div>
                <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Platform Control Modules</p>
                <p class="text-[11px] text-slate-400 mt-1 ml-4">Host access and direct administration across all application modules</p>
            </div>
        </div>

        @php
        $modules = [
            ['href'=>route('superadmin.organizations.index'), 'icon'=>'fa-building-flag',    'label'=>'Carrier Mgmt',    'sub'=>'Provision & manage tenants',       'g'=>'from-[#F28C28] to-[#e07d1f]',   'ring'=>'ring-orange-200/60'],
            ['href'=>route('superadmin.users.index'),         'icon'=>'fa-users-gear',       'label'=>'Users & Staff',   'sub'=>'Cross-tenant identities',          'g'=>'from-blue-500 to-blue-600',       'ring'=>'ring-blue-200/60'],
            ['href'=>route('superadmin.roles.index'),         'icon'=>'fa-shield-halved',    'label'=>'Roles & RBAC',    'sub'=>'Permission matrix',                'g'=>'from-indigo-500 to-indigo-600',   'ring'=>'ring-indigo-200/60'],
            ['href'=>route('superadmin.sso.index'),           'icon'=>'fa-key',              'label'=>'Enterprise SSO',  'sub'=>'SAML / Okta / Azure AD',           'g'=>'from-violet-500 to-violet-600',   'ring'=>'ring-violet-200/60'],
            ['href'=>route('dispatch.board'),                 'icon'=>'fa-map-location-dot', 'label'=>'Dispatch Board',  'sub'=>'Live GPS & load board',            'g'=>'from-teal-500 to-teal-600',       'ring'=>'ring-teal-200/60'],
            ['href'=>route('loads.index'),                   'icon'=>'fa-truck',             'label'=>'Loads & TMS',    'sub'=>'Full load lifecycle',               'g'=>'from-[#F28C28] to-[#c97222]',    'ring'=>'ring-orange-200/60'],
            ['href'=>route('fleet.index'),                   'icon'=>'fa-truck-ramp-box',   'label'=>'Fleet Assets',   'sub'=>'Tractors, trailers, DVIRs',         'g'=>'from-indigo-500 to-indigo-600',   'ring'=>'ring-indigo-200/60'],
            ['href'=>route('drivers.index'),                 'icon'=>'fa-id-card',          'label'=>'Driver Roster',  'sub'=>'CDL, HOS & payroll',                'g'=>'from-teal-600 to-teal-700',       'ring'=>'ring-teal-200/60'],
            ['href'=>route('invoices.index'),                'icon'=>'fa-file-invoice-dollar','label'=>'Invoicing',    'sub'=>'Freight billing & AR',              'g'=>'from-emerald-500 to-emerald-600', 'ring'=>'ring-emerald-200/60'],
            ['href'=>route('safety.index'),                  'icon'=>'fa-hard-hat',         'label'=>'Safety & DOT',   'sub'=>'Incidents, DVIR, compliance',       'g'=>'from-red-500 to-red-600',         'ring'=>'ring-red-200/60'],
            ['href'=>route('superadmin.automation.index'),   'icon'=>'fa-bolt',             'label'=>'Automation',     'sub'=>'Event triggers & rules',            'g'=>'from-yellow-500 to-amber-500',    'ring'=>'ring-yellow-200/60'],
            ['href'=>route('superadmin.audit_logs'),         'icon'=>'fa-file-shield',      'label'=>'Audit Ledger',   'sub'=>'Immutable platform log',            'g'=>'from-slate-600 to-slate-700',     'ring'=>'ring-slate-200/60'],
        ];
        @endphp

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3">
            @foreach($modules as $mod)
            <a href="{{ $mod['href'] }}"
               class="module-card group rounded-2xl bg-white border border-slate-100 p-4 shadow-sm hover:border-[#F28C28]/40 hover:shadow-md transition-all flex flex-col gap-3">
                <div class="module-icon w-10 h-10 rounded-xl bg-gradient-to-br {{ $mod['g'] }} flex items-center justify-center shadow-sm ring-4 {{ $mod['ring'] }}">
                    <i class="fa-solid {{ $mod['icon'] }} text-white text-sm"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-900 group-hover:text-[#F28C28] transition-colors leading-none">{{ $mod['label'] }}</p>
                    <p class="text-[10px] text-slate-400 mt-1 leading-tight">{{ $mod['sub'] }}</p>
                </div>
                <div class="mt-auto pt-2 border-t border-slate-50 flex items-center justify-between">
                    <span class="text-[10px] font-semibold text-slate-400 group-hover:text-[#101C2C] transition-colors">Open →</span>
                </div>
            </a>
            @endforeach
        </div>
    </div>

</div>{{-- /summary --}}

{{-- ═══════════════════════════════
     TAB 2: LOAD PIPELINE
═══════════════════════════════ --}}
<div x-show="activeTab === 'loads'" x-cloak class="p-6 space-y-5">
    <div class="rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
        <div class="glass-dark px-6 py-5 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-black text-white">Full Load Pipeline</h2>
                <p class="text-xs text-white/50 mt-0.5">{{ $totalLoads }} total loads · All lifecycle stages · Platform-wide</p>
            </div>
            <a href="{{ route('loads.index') }}" class="rounded-xl bg-[#F28C28] text-white px-4 py-2 text-xs font-bold hover:bg-[#e07d1f] transition shadow-lg shadow-orange-900/30">
                Open Load Board
            </a>
        </div>
        <div class="p-6 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach([
                ['key'=>'draft',     'label'=>'Draft / Quoted',   'icon'=>'fa-pencil',              'g'=>'from-slate-400 to-slate-500'],
                ['key'=>'booked',    'label'=>'Booked / Planned',  'icon'=>'fa-calendar-check',      'g'=>'from-blue-400 to-blue-500'],
                ['key'=>'active',    'label'=>'In Transit',         'icon'=>'fa-road',                'g'=>'from-[#F28C28] to-[#e07d1f]'],
                ['key'=>'delivered', 'label'=>'Delivered / POD',    'icon'=>'fa-box-archive',         'g'=>'from-emerald-500 to-emerald-600'],
                ['key'=>'invoiced',  'label'=>'Invoiced / Paid',    'icon'=>'fa-file-invoice-dollar', 'g'=>'from-violet-500 to-violet-600'],
                ['key'=>'cancelled', 'label'=>'Exception / Cancel', 'icon'=>'fa-triangle-exclamation','g'=>'from-red-400 to-red-500'],
            ] as $s)
            <div class="rounded-2xl bg-gradient-to-br {{ $s['g'] }} p-5 text-center text-white shadow-sm">
                <i class="fa-solid {{ $s['icon'] }} text-white/80 text-lg mb-3 block"></i>
                <p class="text-4xl font-black leading-none">{{ $loadPipeline[$s['key']] }}</p>
                <p class="text-[11px] text-white/70 font-bold mt-2 uppercase tracking-wider leading-tight">{{ $s['label'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- ═══════════════════════════════
     TAB 3: FLEET & ASSETS
═══════════════════════════════ --}}
<div x-show="activeTab === 'fleet'" x-cloak class="p-6 space-y-5">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        @foreach([
            ['label'=>'Power Units', 'value'=>$totalTrucks,    'sub'=>'Semi-trucks',      'icon'=>'fa-truck',         'g'=>'from-[#F28C28] to-[#e07d1f]'],
            ['label'=>'Trailers',    'value'=>$totalTrailers,  'sub'=>'All types',        'icon'=>'fa-trailer',       'g'=>'from-blue-500 to-blue-600'],
            ['label'=>'Available',   'value'=>$trucksAvailable,'sub'=>'Ready to dispatch','icon'=>'fa-circle-check',  'g'=>'from-emerald-500 to-emerald-600'],
            ['label'=>'Dispatched',  'value'=>$trucksInUse,    'sub'=>'On active loads',  'icon'=>'fa-road',          'g'=>'from-indigo-500 to-indigo-600'],
        ] as $stat)
        <div class="rounded-2xl bg-gradient-to-br {{ $stat['g'] }} p-6 text-white shadow-sm text-center">
            <div class="w-12 h-12 rounded-2xl bg-white/15 flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid {{ $stat['icon'] }} text-white text-xl"></i>
            </div>
            <p class="text-4xl font-black leading-none">{{ number_format($stat['value']) }}</p>
            <p class="font-bold text-white/80 mt-1.5 text-sm">{{ $stat['label'] }}</p>
            <p class="text-xs text-white/50 mt-0.5">{{ $stat['sub'] }}</p>
        </div>
        @endforeach
    </div>
    <div class="rounded-2xl bg-white border border-slate-100 p-6 shadow-sm text-center">
        <a href="{{ route('fleet.index') }}" class="inline-flex items-center gap-2 rounded-xl glass-dark text-white px-6 py-3 text-sm font-bold hover:opacity-90 transition shadow-lg">
            <i class="fa-solid fa-truck-ramp-box"></i> Open Fleet Management Hub
        </a>
    </div>
</div>

{{-- ═══════════════════════════════
     TAB 4: CARRIER TENANTS
═══════════════════════════════ --}}
<div x-show="activeTab === 'carriers'" x-cloak class="p-6 space-y-5">
    <div class="rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
        <div class="glass-dark px-6 py-5 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-black text-white">All Carrier Organizations</h2>
                <p class="text-xs text-white/50 mt-0.5">{{ $tenantCount }} provisioned tenant workspaces with isolated TMS environments</p>
            </div>
            <a href="{{ route('superadmin.organizations.index') }}" class="rounded-xl bg-[#F28C28] text-white px-4 py-2 text-xs font-bold hover:bg-[#e07d1f] transition shadow-lg shadow-orange-900/30">
                + Provision New Carrier
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead>
                    <tr class="text-[10px] font-bold text-slate-400 uppercase tracking-widest text-left bg-slate-50/60 border-b border-slate-100">
                        <th class="px-6 py-3.5">Carrier</th><th class="px-6 py-3.5">DOT / MC</th>
                        <th class="px-6 py-3.5">Users</th><th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Joined</th><th class="px-6 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($recentTenants as $org)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-[#101C2C] to-[#1e3550] text-white flex items-center justify-center text-xs font-black shadow-sm">{{ substr($org->name,0,1) }}</div>
                                <div>
                                    <p class="font-bold text-slate-900">{{ $org->name }}</p>
                                    <p class="text-[11px] text-slate-400 font-mono">{{ $org->slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-slate-600">{{ $org->dot_number ?? '—' }} / {{ $org->mc_number ?? '—' }}</td>
                        <td class="px-6 py-4 font-bold text-slate-900">{{ $org->users_count }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($org->status ?? 'active') === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ ($org->status ?? 'active') === 'active' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ ucfirst($org->status ?? 'active') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-slate-400">{{ $org->created_at->format('M d, Y') }}</td>
                        <td class="px-6 py-4 text-right">
                            <button @click="targetOrgId='{{ $org->id }}';targetOrgName='{{ addslashes($org->name) }}';breakGlassModalOpen=true;activeTab='summary'"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-gradient-to-br from-amber-50 to-orange-50 px-3 py-1.5 text-xs font-bold text-amber-800 hover:border-amber-400 hover:shadow-sm transition">
                                <i class="fa-solid fa-user-shield text-[11px] text-amber-600"></i> Break-Glass
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="py-10 text-center text-slate-400">No tenants provisioned yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════
     TAB 5: LIVE ACTIVITY
═══════════════════════════════ --}}
<div x-show="activeTab === 'activity'" x-cloak class="p-6 space-y-5">
    <div class="rounded-2xl bg-white border border-slate-100 shadow-sm overflow-hidden">
        <div class="glass-dark px-6 py-5 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-black text-white">Platform Activity Stream</h2>
                <p class="text-xs text-white/50 mt-0.5">Live immutable audit log across all carrier tenants</p>
            </div>
            <a href="{{ route('superadmin.audit_logs') }}" class="rounded-xl bg-[#F28C28] text-white px-4 py-2 text-xs font-bold hover:bg-[#e07d1f] transition">
                Full Audit Ledger
            </a>
        </div>
        <div class="divide-y divide-slate-50">
            @forelse($recentActivity as $log)
            <div class="flex items-start gap-4 px-6 py-4 hover:bg-slate-50/50 transition group">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#101C2C] to-[#1e3550] text-white flex items-center justify-center text-sm font-black shrink-0 shadow-sm">
                    {{ substr($log->actor?->name ?? 'S', 0, 1) }}
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <p class="text-xs text-slate-700">
                        <strong class="font-bold text-slate-900">{{ $log->actor?->name ?? 'System Agent' }}</strong>
                        <span class="text-slate-400"> performed </span>
                        <code class="font-mono bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded text-[10px] border border-slate-200">{{ $log->action }}</code>
                        @if($log->organization)
                        <span class="text-slate-400"> for </span>
                        <strong class="font-semibold text-[#101C2C]">{{ $log->organization->name }}</strong>
                        @endif
                    </p>
                    <p class="text-[11px] text-slate-400 mt-1">{{ $log->created_at?->diffForHumans() }}</p>
                </div>
                <div class="text-[10px] text-slate-300 font-mono pt-0.5">{{ $log->created_at?->format('H:i') }}</div>
            </div>
            @empty
            <div class="py-16 text-center">
                <i class="fa-solid fa-wave-square text-3xl text-slate-200 mb-3 block"></i>
                <p class="text-sm font-semibold text-slate-400">No activity logged yet</p>
            </div>
            @endforelse
        </div>
    </div>
</div>

</div>{{-- /content area --}}
</div>{{-- /x-data --}}

{{-- ═══════════════════════════════
     BREAK-GLASS MODAL
═══════════════════════════════ --}}
<div x-data="{ breakGlassModalOpen: false, targetOrgId: '', targetOrgName: '' }"
     x-show="$root.breakGlassModalOpen ?? false" x-cloak class="relative z-50">
</div>

{{-- Global modal tied to root x-data --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Break glass modal via Alpine on root div
    const rootEl = document.querySelector('[x-data]');
});
</script>

{{-- Use a separate dedicated modal overlay --}}
<div x-data="{ get open() { return document.querySelector('[x-data]')?._x_dataStack?.[0]?.breakGlassModalOpen; } }"></div>

{{-- Break-glass modal rendered via the parent x-data component --}}
<div x-show="$store.bgModal?.open ?? false" x-cloak class="hidden"></div>

{{-- Proper modal attached to main scope --}}
<div id="bgModal" class="hidden fixed inset-0 z-50">
    <div class="fixed inset-0 bg-[#101C2C]/70 backdrop-blur-sm" onclick="closeBGModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
            <div class="glass-dark px-6 py-5 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500/20 border border-amber-400/30 flex items-center justify-center">
                    <i class="fa-solid fa-triangle-exclamation text-amber-400"></i>
                </div>
                <div>
                    <h2 class="text-sm font-black text-white">Break-Glass Impersonation</h2>
                    <p class="text-xs text-white/50 mt-0.5">Emergency audited access — all actions permanently logged</p>
                </div>
            </div>
            <div class="p-6">
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 mb-5">
                    <strong>Target Tenant:</strong> <span id="bgOrgName" class="font-bold"></span><br>
                    Every read, write, and export will be tagged with your SuperAdmin credentials.
                </div>
                <form id="bgForm" action="{{ route('superadmin.break_glass.start') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="organization_id" id="bgOrgId">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Business Justification <span class="text-red-500">*</span>
                        </label>
                        <textarea name="reason" rows="3" required
                            class="w-full rounded-xl border border-slate-200 p-3 text-xs text-slate-700 focus:border-[#F28C28] focus:outline-none resize-none"
                            placeholder="e.g., Investigating EDI transaction failure in ticket #INC-4491..."></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Session Duration <span class="text-slate-400">(15–120 minutes)</span>
                        </label>
                        <input type="number" name="duration_minutes" value="60" min="15" max="120" required
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs focus:border-[#F28C28] focus:outline-none">
                    </div>
                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" onclick="closeBGModal()"
                            class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">Cancel</button>
                        <button type="submit"
                            class="rounded-xl bg-gradient-to-r from-amber-600 to-orange-600 px-5 py-2.5 text-xs font-bold text-white hover:opacity-90 transition shadow-lg shadow-amber-900/20">
                            <i class="fa-solid fa-user-shield mr-1.5"></i> Acknowledge & Impersonate
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openBGModal(orgId, orgName) {
    document.getElementById('bgOrgId').value = orgId;
    document.getElementById('bgOrgName').textContent = orgName;
    document.getElementById('bgModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeBGModal() {
    document.getElementById('bgModal').classList.add('hidden');
    document.body.style.overflow = '';
}

// Override alpine click handlers to use vanilla modal
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[\\@click*="breakGlassModalOpen"]').forEach(btn => {
        const original = btn.getAttribute('@click') || btn.getAttribute('x-on:click') || '';
        const orgIdMatch = original.match(/targetOrgId\s*=\s*'([^']*)'/);
        const orgNameMatch = original.match(/targetOrgName\s*=\s*'([^']*)'/);
        if (orgIdMatch && orgNameMatch) {
            const oid = orgIdMatch[1], oname = orgNameMatch[1];
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                openBGModal(oid, oname);
            });
        }
    });
});

// ── Chart.js: Equipment Type Bar ─────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const equipCtx = document.getElementById('equipmentChart');
    if (equipCtx) {
        @php
            $eqLabels = array_map(fn($k) => match($k) {
                'dry_van'=>'Dry Van','flatbed'=>'Flatbed','reefer'=>'Reefer',
                'step_deck'=>'Step Deck','tanker'=>'Tanker','ltl'=>'LTL',
                default => ucwords(str_replace('_',' ',$k))
            }, array_keys($loadsByEquipment));
            $eqVals = array_values($loadsByEquipment);
            if (empty($eqVals)) { $eqLabels = ['Dry Van','Flatbed','Reefer','Step Deck']; $eqVals = [2,0,0,0]; }
        @endphp
        new Chart(equipCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($eqLabels) !!},
                datasets: [{
                    label: 'Loads',
                    data: {!! json_encode($eqVals) !!},
                    backgroundColor: ['#F28C28','#101C2C','#3B82F6','#10B981','#8B5CF6','#EF4444','#14B8A6'],
                    borderRadius: 10,
                    barThickness: 32,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#101C2C',
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 11 },
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: { label: c => ` ${c.raw} load${c.raw !== 1 ? 's' : ''}` }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11, weight: '600' }, color: '#94A3B8' } },
                    y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 }, color: '#CBD5E1' }, grid: { color: '#F8FAFC' } }
                }
            }
        });
    }

    // ── Fleet Donut ───────────────────────────────────────────────────
    const fleetCtx = document.getElementById('fleetDonut');
    if (fleetCtx) {
        const avail = {{ $trucksAvailable }};
        const inUse = {{ $trucksInUse }};
        const hasData = (avail + inUse) > 0;
        new Chart(fleetCtx, {
            type: 'doughnut',
            data: {
                labels: ['Available', 'Dispatched'],
                datasets: [{
                    data: hasData ? [avail, inUse] : [1, 0],
                    backgroundColor: hasData ? ['#10B981', '#F28C28'] : ['#E2E8F0', '#E2E8F0'],
                    borderWidth: 0,
                    hoverOffset: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '74%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#101C2C',
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: { label: c => ` ${c.raw} truck${c.raw !== 1 ? 's' : ''}` }
                    }
                }
            }
        });
    }
});
</script>
</x-app-layout>
