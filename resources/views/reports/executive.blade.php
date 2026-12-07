<x-app-layout>

{{-- ══════════════════════════════════════════════════════════════════
     EXECUTIVE ANALYTICS & FLEET KPI DASHBOARD — LOGIMIND TMS
══════════════════════════════════════════════════════════════════ --}}

<style>
    .kpi-card { transition: transform 0.18s cubic-bezier(.4,0,.2,1), box-shadow 0.18s ease; }
    .kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 30px -6px rgba(16,28,44,.12); }
    .glass-dark { background: linear-gradient(135deg,#101C2C 0%,#162540 60%,#1a2f50 100%); }
    .section-rule::before { content:''; display:inline-block; width:3px; height:14px; background:linear-gradient(to bottom,#F28C28,#f5a84e); border-radius:9px; margin-right:8px; vertical-align:middle; }
</style>

<div class="space-y-0" x-data="{
    printReport() {
        window.print();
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
                        <i class="fa-solid fa-chart-line text-white text-lg"></i>
                    </div>
                    <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-emerald-400 border-2 border-[#101C2C]"></span>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-xs font-semibold text-white/50 mb-1">
                        <span>Intelligence &amp; Analytics</span>
                        <span class="text-white/30">/</span>
                        <span class="text-[#F28C28] font-bold">Executive KPI Suite</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-black text-white tracking-tight leading-none">Executive Analytics &amp; Fleet KPIs</h1>
                        @if($isSuperAdmin && !$selectedOrganization)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[10px] font-bold text-white/80 border border-white/10">
                                <i class="fa-solid fa-globe text-[#F28C28] text-[9px]"></i> Platform Consolidated
                            </span>
                        @elseif($selectedOrganization)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#F28C28]/20 px-2.5 py-0.5 text-[10px] font-bold text-[#F28C28] border border-[#F28C28]/30">
                                <i class="fa-solid fa-building-flag text-[9px]"></i> {{ $selectedOrganization->name }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-white/50 mt-1 font-medium">Financial revenue velocity, operating margins, deadhead mile reduction, and compliance index</p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('reports.executive', array_merge(request()->all(), ['export' => 'csv'])) }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-white/80 hover:bg-white/10 hover:text-white transition backdrop-blur-sm"
                   title="Download spreadsheet report">
                    <i class="fa-solid fa-cloud-arrow-down text-white/50 text-[11px]"></i> Export CSV
                </a>

                <a href="{{ url('/api/v1/reports/financial-summary'.($orgId ? '?organization_id='.$orgId : '')) }}" 
                   target="_blank" 
                   class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-white/80 hover:bg-white/10 hover:text-white transition backdrop-blur-sm">
                    <i class="fa-solid fa-code text-white/50 text-[11px]"></i> JSON API
                </a>

                <button type="button"
                    @click="printReport()"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] px-4 py-2 text-xs font-bold text-white shadow-lg shadow-orange-900/30 hover:bg-[#e07d1f] transition">
                    <i class="fa-solid fa-print text-[11px]"></i> Print Report
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         MAIN BODY CONTENT
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-[#F5F6F8] min-h-screen p-6 space-y-6">

        {{-- ── SECTION 0: COMMAND & FILTER TOOLBAR ────────────────────── --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-sm">
            <form method="GET" action="{{ route('reports.executive') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                
                {{-- Left: Preset Buttons --}}
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mr-1">Period:</span>
                    @php
                        $presets = [
                            ['key' => '7d',  'label' => 'Last 7 Days'],
                            ['key' => '30d', 'label' => 'Last 30 Days'],
                            ['key' => 'mtd', 'label' => 'Month to Date'],
                            ['key' => 'qtd', 'label' => 'Quarter to Date'],
                            ['key' => 'ytd', 'label' => 'Year to Date'],
                        ];
                    @endphp

                    @foreach($presets as $p)
                        <a href="{{ route('reports.executive', array_merge(request()->except(['start_date', 'end_date']), ['preset' => $p['key']])) }}"
                           class="inline-flex items-center rounded-xl px-3 py-1.5 text-xs font-bold transition {{ ($preset === $p['key'] && !request('start_date')) ? 'bg-[#101C2C] text-white shadow-sm' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/70' }}">
                            {{ $p['label'] }}
                        </a>
                    @endforeach
                </div>

                {{-- Right: Carrier Scope (for SuperAdmin) & Custom Date Pickers --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    
                    {{-- Carrier Filter for Super Admin --}}
                    @if($isSuperAdmin && $organizations->count() > 0)
                        <div class="relative">
                            <select 
                                name="organization_id" 
                                onchange="this.form.submit()"
                                class="rounded-xl border border-slate-200 bg-slate-50/80 pl-3 pr-8 py-1.5 text-xs font-semibold text-slate-700 focus:border-[#F28C28] focus:bg-white focus:outline-none transition"
                            >
                                <option value="" {{ empty($orgId) ? 'selected' : '' }}>🌐 All Carriers (Platform Consolidated)</option>
                                @foreach($organizations as $o)
                                    <option value="{{ $o->id }}" {{ $orgId === $o->id ? 'selected' : '' }}>
                                        🏢 {{ $o->name }} {{ $o->dot_number ? '(DOT: '.$o->dot_number.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    {{-- Custom Date Inputs --}}
                    <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200/80 rounded-xl px-2.5 py-1 text-xs">
                        <input 
                            type="date" 
                            name="start_date" 
                            value="{{ $startDate }}" 
                            class="border-0 bg-transparent p-0 text-xs font-semibold text-slate-700 focus:ring-0"
                        >
                        <span class="text-slate-400">→</span>
                        <input 
                            type="date" 
                            name="end_date" 
                            value="{{ $endDate }}" 
                            class="border-0 bg-transparent p-0 text-xs font-semibold text-slate-700 focus:ring-0"
                        >
                    </div>

                    <button type="submit" class="rounded-xl bg-[#101C2C] px-3.5 py-1.5 text-xs font-bold text-white hover:bg-slate-800 transition">
                        Apply
                    </button>

                    @if(request('start_date') || request('organization_id') || (request('preset') && request('preset') !== '30d'))
                        <a href="{{ route('reports.executive') }}" class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-500 hover:bg-slate-50 transition" title="Reset filters">
                            <i class="fa-solid fa-arrow-rotate-left text-[10px]"></i>
                        </a>
                    @endif
                </div>

            </form>
        </div>

        {{-- ── SECTION 1: FINANCIAL PERFORMANCE HERO CARDS ───────────── --}}
        <div>
            <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500 mb-3">1. Financial Revenue &amp; Operating Margins</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                {{-- Gross Billed Revenue --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-blue-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white shadow-sm shadow-blue-200">
                            <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Billed</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">${{ number_format($report['financial']['total_billed_revenue'], 2) }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Gross Billed Revenue</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Total freight invoices generated</p>
                </div>

                {{-- Cash Collected --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-emerald-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center text-white shadow-sm shadow-emerald-200">
                            <i class="fa-solid fa-circle-check text-sm"></i>
                        </div>
                        @php
                            $collectionRate = $report['financial']['total_billed_revenue'] > 0 
                                ? round(($report['financial']['total_cash_collected'] / $report['financial']['total_billed_revenue']) * 100) 
                                : 100;
                        @endphp
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full">
                            {{ $collectionRate }}% Collected
                        </span>
                    </div>
                    <p class="text-3xl font-black text-emerald-600 tracking-tight leading-none">${{ number_format($report['financial']['total_cash_collected'], 2) }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Cash Ingested</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Customer payments reconciled</p>
                </div>

                {{-- Open A/R Balance --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-amber-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 flex items-center justify-center text-white shadow-sm shadow-amber-200">
                            <i class="fa-solid fa-hourglass-half text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Outstanding</span>
                    </div>
                    <p class="text-3xl font-black text-amber-600 tracking-tight leading-none">${{ number_format($report['financial']['open_ar_balance'], 2) }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Open A/R Balance</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Pending shipper invoice collections</p>
                </div>

                {{-- Net Operating Margin --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-violet-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-violet-500 to-violet-600 flex items-center justify-center text-white shadow-sm shadow-violet-200">
                            <i class="fa-solid fa-chart-pie text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-violet-700 bg-violet-50 border border-violet-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Margin</span>
                    </div>
                    <p class="text-3xl font-black text-violet-600 tracking-tight leading-none">{{ $report['financial']['net_operating_margin_pct'] }}%</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Operating Margin</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Est. Net: <strong class="text-slate-700">${{ number_format($report['financial']['estimated_operating_profit'], 2) }}</strong></p>
                </div>

            </div>
        </div>

        {{-- ── SECTION 2: OPERATING EXPENSE & MARGIN WATERFALL ─────────── --}}
        <div class="rounded-2xl bg-white border border-slate-100 p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Operating Cost &amp; Profit Bridge</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 ml-4">Breakdown of gross billed freight revenue into payroll, equipment maintenance, and net profit</p>
                </div>
                <div class="text-xs font-bold text-slate-600">
                    Gross: <span class="font-mono text-slate-900">${{ number_format($report['financial']['total_billed_revenue'], 2) }}</span>
                </div>
            </div>

            @php
                $rev = max(0.01, $report['financial']['total_billed_revenue']);
                $payroll = $report['financial']['total_driver_payroll'];
                $maint = $report['financial']['total_maintenance_expense'];
                $profit = max(0, $report['financial']['estimated_operating_profit']);

                $payrollPct = min(100, round(($payroll / $rev) * 100));
                $maintPct = min(100 - $payrollPct, round(($maint / $rev) * 100));
                $profitPct = max(0, 100 - ($payrollPct + $maintPct));
            @endphp

            {{-- Visual Multi-Segment Bar --}}
            <div class="w-full h-3.5 bg-slate-100 rounded-full overflow-hidden flex gap-0.5 mb-5">
                <div class="bg-blue-500 h-full rounded-l-full transition-all duration-500" style="width: {{ $payrollPct }}%" title="Driver Settlements: ${{ number_format($payroll, 2) }} ({{ $payrollPct }}%)"></div>
                <div class="bg-amber-500 h-full transition-all duration-500" style="width: {{ $maintPct }}%" title="Fleet Maintenance: ${{ number_format($maint, 2) }} ({{ $maintPct }}%)"></div>
                <div class="bg-emerald-500 h-full rounded-r-full transition-all duration-500" style="width: {{ $profitPct }}%" title="Operating Profit: ${{ number_format($profit, 2) }} ({{ $profitPct }}%)"></div>
            </div>

            {{-- Breakdown Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Gross Billed</span>
                    <p class="text-xl font-black text-slate-900 mt-1">${{ number_format($report['financial']['total_billed_revenue'], 2) }}</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">100% of top-line</p>
                </div>

                <div class="rounded-xl bg-blue-50/60 border border-blue-100 p-3.5">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Driver Payroll</span>
                    </div>
                    <p class="text-xl font-black text-blue-900 mt-1">-${{ number_format($payroll, 2) }}</p>
                    <p class="text-[10px] text-blue-600 mt-0.5">{{ $payrollPct }}% of revenue</p>
                </div>

                <div class="rounded-xl bg-amber-50/60 border border-amber-100 p-3.5">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Maintenance</span>
                    </div>
                    <p class="text-xl font-black text-amber-900 mt-1">-${{ number_format($maint, 2) }}</p>
                    <p class="text-[10px] text-amber-600 mt-0.5">{{ $maintPct }}% of revenue</p>
                </div>

                <div class="rounded-xl bg-emerald-50/60 border border-emerald-100 p-3.5">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Net Operating Profit</span>
                    </div>
                    <p class="text-xl font-black text-emerald-900 mt-1">${{ number_format($profit, 2) }}</p>
                    <p class="text-[10px] text-emerald-600 mt-0.5">{{ $report['financial']['net_operating_margin_pct'] }}% net margin</p>
                </div>
            </div>
        </div>

        {{-- ── SECTION 3: INTERACTIVE CHARTS ROW ───────────────────────── --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            
            {{-- Chart 1: Financial Allocation --}}
            <div class="rounded-2xl bg-white border border-slate-100 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Financial Revenue Allocation</p>
                        <p class="text-[11px] text-slate-400 mt-0.5 ml-4">Cash collected, payroll disbursements &amp; net operating profit</p>
                    </div>
                    <span class="text-[10px] font-bold text-slate-400 bg-slate-100 px-2 py-0.5 rounded-md">USD</span>
                </div>
                <div class="relative h-56">
                    <canvas id="financialChart"></canvas>
                </div>
            </div>

            {{-- Chart 2: Mileage & Deadhead Distribution --}}
            <div class="rounded-2xl bg-white border border-slate-100 p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500">Fleet Mileage &amp; Deadhead</p>
                        <p class="text-[11px] text-slate-400 mt-0.5 ml-4">Loaded freight miles vs empty deadhead repositioning</p>
                    </div>
                    <span class="text-[10px] font-bold text-slate-400 bg-slate-100 px-2 py-0.5 rounded-md">Miles</span>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-6 py-2">
                    <div class="relative w-44 h-44 shrink-0">
                        <canvas id="mileageChart"></canvas>
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="text-xl font-black text-slate-900">{{ number_format($report['fleet_efficiency']['total_loaded_miles'] + $report['fleet_efficiency']['total_empty_miles']) }}</span>
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Total Miles</span>
                        </div>
                    </div>
                    <div class="flex-1 space-y-3 w-full">
                        <div class="flex items-center justify-between rounded-xl bg-blue-50 px-3 py-2 border border-blue-100">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-xs bg-blue-500"></span>
                                <span class="text-xs font-semibold text-blue-900">Loaded Miles</span>
                            </div>
                            <span class="text-xs font-black text-blue-900 font-mono">{{ number_format($report['fleet_efficiency']['total_loaded_miles']) }} mi</span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl bg-amber-50 px-3 py-2 border border-amber-100">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-xs bg-[#F28C28]"></span>
                                <span class="text-xs font-semibold text-amber-900">Empty Deadhead</span>
                            </div>
                            <span class="text-xs font-black text-amber-900 font-mono">{{ number_format($report['fleet_efficiency']['total_empty_miles']) }} mi</span>
                        </div>
                        <div class="flex items-center justify-between px-3 text-[11px] text-slate-400">
                            <span>Deadhead Ratio:</span>
                            <span class="font-bold {{ $report['fleet_efficiency']['deadhead_reduction_target_met'] ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ $report['fleet_efficiency']['deadhead_percentage'] }}% (Target &le; 12.0%)
                            </span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- ── SECTION 4: OPERATIONAL BENCHMARKS (DEADHEAD & BILLING) ──── --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            
            {{-- Deadhead Reduction Card --}}
            <div class="rounded-2xl bg-white border border-slate-100 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Fleet Efficiency &amp; Deadhead Reduction</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Strategic target: Keep deadhead miles below 12.0%</p>
                    </div>
                    @if($report['fleet_efficiency']['deadhead_reduction_target_met'])
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check text-emerald-500"></i> Target Met
                        </span>
                    @else
                        <span class="rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-xs font-bold text-amber-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Optimize Dispatch
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                        <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">Empty Miles</span>
                        <p class="text-2xl font-black text-slate-900 font-mono mt-1">{{ number_format($report['fleet_efficiency']['total_empty_miles']) }} <span class="text-xs font-normal text-slate-400">mi</span></p>
                        <p class="text-[10px] text-slate-400 mt-0.5">Loaded: {{ number_format($report['fleet_efficiency']['total_loaded_miles']) }} mi</p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                        <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">Deadhead %</span>
                        <p class="text-2xl font-black font-mono mt-1 {{ $report['fleet_efficiency']['deadhead_reduction_target_met'] ? 'text-emerald-600' : 'text-amber-600' }}">{{ $report['fleet_efficiency']['deadhead_percentage'] }}%</p>
                        <p class="text-[10px] text-slate-400 mt-0.5">Benchmark: &le; 12.0%</p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                        <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">Average Rate / Mile</span>
                        <p class="text-2xl font-black text-slate-900 font-mono mt-1">${{ number_format($report['fleet_efficiency']['avg_rate_per_mile'], 2) }}</p>
                        <p class="text-[10px] text-slate-400 mt-0.5">Gross revenue RPM</p>
                    </div>

                    <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-100">
                        <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider">Power Unit Utilization</span>
                        <p class="text-2xl font-black text-emerald-600 font-mono mt-1">{{ $report['fleet_efficiency']['fleet_utilization_pct'] }}%</p>
                        <p class="text-[10px] text-slate-400 mt-0.5">Active vs total tractors</p>
                    </div>
                </div>
            </div>

            {{-- Billing Velocity Card --}}
            <div class="rounded-2xl bg-white border border-slate-100 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Cash Flow Velocity (Delivery to Invoice)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Target: Delivery to invoice &lt; 24h for &ge; 80% of loads</p>
                    </div>
                    @if($report['billing_velocity']['target_24h_met'])
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check text-emerald-500"></i> Compliant
                        </span>
                    @else
                        <span class="rounded-full bg-rose-50 border border-rose-200 px-3 py-1 text-xs font-bold text-rose-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-triangle-exclamation text-rose-500"></i> Attention
                        </span>
                    @endif
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Under 24h Turnaround Rate:</span>
                        <span class="text-3xl font-black font-mono text-emerald-600">{{ $report['billing_velocity']['fast_billing_pct'] }}%</span>
                    </div>

                    {{-- Progress Bar --}}
                    <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                        <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-3 rounded-full transition-all duration-500" style="width: {{ $report['billing_velocity']['fast_billing_pct'] }}%"></div>
                    </div>

                    <div class="flex justify-between text-xs text-slate-400">
                        <span>Benchmark Target: 80.0%</span>
                        <span>Evaluated Loads: <strong class="text-slate-700">{{ $report['billing_velocity']['evaluated_loads'] }}</strong></span>
                    </div>

                    <div class="rounded-xl bg-orange-50/60 p-3.5 border border-orange-100 text-xs text-orange-950 flex items-start gap-2.5">
                        <i class="fa-solid fa-bolt text-[#F28C28] mt-0.5"></i>
                        <div>
                            <strong class="font-bold text-[#101C2C]">Zero-Touch Automation Engine:</strong>
                            <p class="text-[11px] text-slate-600 mt-0.5">Verified electronic PODs trigger autonomous invoice creation instantly, eliminating traditional 3-day billing latency.</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- ── SECTION 5: SAFETY & COMPLIANCE INDEX ───────────────────── --}}
        <div>
            <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500 mb-3">5. Safety &amp; DOT Compliance Index</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                {{-- Total Incidents --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-hard-hat"></i>
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Events</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 font-mono">{{ $report['safety_compliance']['total_incidents'] }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Total Safety Events</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Claims &amp; incident logs</p>
                </div>

                {{-- DOT Recordable Collisions --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-8 h-8 rounded-xl {{ $report['safety_compliance']['dot_recordable_incidents'] > 0 ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-600' }} flex items-center justify-center text-xs">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <span class="text-[10px] font-bold {{ $report['safety_compliance']['dot_recordable_incidents'] > 0 ? 'text-red-700 bg-red-50' : 'text-emerald-700 bg-emerald-50' }} px-2 py-0.5 rounded-full uppercase tracking-wider">DOT</span>
                    </div>
                    <p class="text-3xl font-black font-mono {{ $report['safety_compliance']['dot_recordable_incidents'] > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                        {{ $report['safety_compliance']['dot_recordable_incidents'] }}
                    </p>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Recordable Collisions</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">FMCSA crash registry threshold</p>
                </div>

                {{-- DVIR Inspections --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </div>
                        <span class="text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full uppercase tracking-wider">DVIR</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 font-mono">{{ $report['safety_compliance']['total_dvir_inspections'] }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Inspections Completed</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Pre-trip &amp; post-trip DVIR logs</p>
                </div>

                {{-- Open Uncorrected Defects --}}
                <div class="kpi-card rounded-2xl bg-white border border-slate-100 p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-8 h-8 rounded-xl {{ $report['safety_compliance']['open_dvir_defects'] > 0 ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600' }} flex items-center justify-center text-xs">
                            <i class="fa-solid fa-wrench"></i>
                        </div>
                        <span class="text-[10px] font-bold {{ $report['safety_compliance']['open_dvir_defects'] > 0 ? 'text-amber-700 bg-amber-50' : 'text-emerald-700 bg-emerald-50' }} px-2 py-0.5 rounded-full uppercase tracking-wider">Defects</span>
                    </div>
                    <p class="text-3xl font-black font-mono {{ $report['safety_compliance']['open_dvir_defects'] > 0 ? 'text-amber-600' : 'text-emerald-600' }}">
                        {{ $report['safety_compliance']['open_dvir_defects'] }}
                    </p>
                    <p class="text-xs font-semibold text-slate-500 mt-1">Uncorrected Defects</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Requires mechanic sign-off</p>
                </div>

            </div>
        </div>

    </div>

</div>

{{-- ═══════════════════════════════════════════════════════════════
     CHART.JS CONFIGURATION SCRIPT
═══════════════════════════════════════════════════════════════ --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Financial Allocation Bar Chart
    const finCtx = document.getElementById('financialChart');
    if (finCtx) {
        new Chart(finCtx, {
            type: 'bar',
            data: {
                labels: ['Billed Revenue', 'Cash Ingested', 'Driver Settlements', 'Operating Profit'],
                datasets: [{
                    label: 'USD',
                    data: [
                        {{ (float) $report['financial']['total_billed_revenue'] }},
                        {{ (float) $report['financial']['total_cash_collected'] }},
                        {{ (float) $report['financial']['total_driver_payroll'] }},
                        {{ (float) $report['financial']['estimated_operating_profit'] }}
                    ],
                    backgroundColor: [
                        '#3B82F6', // Blue: Billed
                        '#10B981', // Green: Cash
                        '#F28C28', // Orange: Payroll
                        '#8B5CF6'  // Purple: Net
                    ],
                    borderRadius: 8,
                    barThickness: 28,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#101C2C',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (ctx) {
                                return ' $' + Number(ctx.raw).toLocaleString('en-US', { minimumFractionDigits: 2 });
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11, weight: '600' }, color: '#64748B' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: { size: 10 },
                            color: '#94A3B8',
                            callback: function (val) {
                                return '$' + Number(val).toLocaleString();
                            }
                        },
                        grid: { color: '#F1F5F9' }
                    }
                }
            }
        });
    }

    // 2. Mileage & Deadhead Donut Chart
    const milesCtx = document.getElementById('mileageChart');
    if (milesCtx) {
        const loaded = {{ (float) $report['fleet_efficiency']['total_loaded_miles'] }};
        const empty = {{ (float) $report['fleet_efficiency']['total_empty_miles'] }};
        const hasMiles = (loaded + empty) > 0;

        new Chart(milesCtx, {
            type: 'doughnut',
            data: {
                labels: ['Loaded Miles', 'Empty Deadhead'],
                datasets: [{
                    data: hasMiles ? [loaded, empty] : [1, 0],
                    backgroundColor: hasMiles ? ['#3B82F6', '#F28C28'] : ['#E2E8F0', '#E2E8F0'],
                    borderWidth: 0,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#101C2C',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + Number(ctx.raw).toLocaleString() + ' miles';
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
</x-app-layout>
