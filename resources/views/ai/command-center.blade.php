<x-app-layout>
    <div class="space-y-6" x-data="{
        newNegModal: false,
        testBrokerModal: false,
        activeSessionId: '',
        activeBrokerName: ''
    }">
        <!-- Enterprise Dark Header Banner -->
        <div class="relative overflow-hidden rounded-2xl bg-[#101C2C] p-6 lg:p-8 text-white shadow-xl border border-slate-800">
            <!-- Background Decorative Glow -->
            <div class="absolute -right-20 -top-20 h-72 w-72 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-1/3 -bottom-24 h-64 w-64 rounded-full bg-[#F28C28]/10 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <!-- Breadcrumbs & Status -->
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400 mb-2">
                        <span>Operations & Autonomous Systems</span>
                        <span class="text-slate-600">/</span>
                        <span class="text-slate-200">AI Command Center</span>
                        <span class="ml-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            AUTONOMOUS SYSTEMS ACTIVE
                        </span>
                    </div>

                    <h1 class="text-2xl lg:text-3xl font-black tracking-tight text-white flex items-center gap-3">
                        <i class="fa-solid fa-microchip text-[#F28C28]"></i>
                        AI Intelligence Command Center
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Autonomous Freight Rate Negotiation, Dynamic Floor Guardrail & Margin Defense, Deadhead Reduction Scorer, and Interactive Fleet Copilot.
                    </p>
                </div>

                <!-- Action Controls & Tenant Switcher -->
                <div class="flex flex-wrap items-center gap-3">
                    @if($isSuperAdmin && $organizations->count() > 0)
                        <form method="GET" action="{{ route('ai.command_center') }}" class="flex items-center gap-2">
                            <label for="ai_org_select" class="text-xs text-slate-300 font-semibold whitespace-nowrap">Carrier Scope:</label>
                            <select id="ai_org_select" name="organization_id" onchange="this.form.submit()" class="rounded-xl bg-slate-900/90 border border-slate-700 text-xs text-white px-3 py-2 focus:ring-2 focus:ring-[#F28C28] focus:border-transparent">
                                <option value="">Platform Wide (All Tenants)</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ $selectedOrgId == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <a href="{{ route('ai.review_queue') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2 text-xs font-bold text-white shadow-sm transition">
                        <i class="fa-solid fa-clipboard-check text-indigo-400"></i>
                        <span>Review Queue</span>
                        @if($metrics['pending_reviews'] > 0)
                            <span class="ml-1 inline-flex items-center justify-center rounded-full bg-indigo-600 px-2 py-0.5 text-[10px] font-bold text-white">
                                {{ $metrics['pending_reviews'] }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('voice.monitor') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2 text-xs font-bold text-slate-200 shadow-sm transition">
                        <i class="fa-solid fa-headset text-cyan-400"></i>
                        <span>Voice Monitor</span>
                    </a>

                    <button type="button" @click="newNegModal = true" class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] text-white px-4 py-2 text-xs font-bold shadow-lg shadow-[#F28C28]/25 transition">
                        <i class="fa-solid fa-robot"></i>
                        <span>+ Open Negotiation Session</span>
                    </button>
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

        <!-- Executive KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Active Negotiations -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Active AI Negotiations</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <i class="fa-solid fa-comments-dollar text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-slate-900">{{ $metrics['active_negotiations'] }}</span>
                    <span class="text-xs font-medium text-slate-400">active sessions</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-indigo-600 font-medium">
                    <i class="fa-solid fa-bolt text-[11px]"></i>
                    <span>Autonomous Model I reasoning</span>
                </div>
            </div>

            <!-- Floor Rate Overrides -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Floor Rate Protections</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i class="fa-solid fa-shield-halved text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-amber-600">{{ $metrics['floor_overrides_today'] }}</span>
                    <span class="text-xs font-medium text-slate-400">today</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-amber-700 font-medium">
                    <i class="fa-solid fa-lock text-[11px]"></i>
                    <span>Sub-margin broker bids blocked</span>
                </div>
            </div>

            <!-- Pending Human Approvals -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pending Human Approvals</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-purple-50 text-purple-600">
                        <i class="fa-solid fa-user-check text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-purple-600">{{ $metrics['pending_reviews'] }}</span>
                    <span class="text-xs font-medium text-slate-400">in review queue</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-purple-600 font-medium">
                    <i class="fa-solid fa-circle-exclamation text-[11px]"></i>
                    <span>High-risk threshold gating</span>
                </div>
            </div>

            <!-- System Operating Margin -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Fleet Operating Margin</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-chart-line text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight {{ $metrics['system_margin_pct'] >= 15.0 ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ number_format($metrics['system_margin_pct'], 1) }}%
                    </span>
                    <span class="text-xs font-medium text-slate-400">net margin</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs font-medium {{ $metrics['system_margin_pct'] >= 15.0 ? 'text-emerald-600' : 'text-amber-600' }}">
                    <i class="fa-solid {{ $metrics['system_margin_pct'] >= 15.0 ? 'fa-circle-check' : 'fa-triangle-exclamation' }} text-[11px]"></i>
                    <span>Target benchmark &ge; 15.0%</span>
                </div>
            </div>
        </div>

        <!-- 2-Column Core Layout -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Active Broker Negotiations & Deadhead Scorer & Revenue Breakdown -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Negotiations Board -->
                <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white font-bold text-xs">
                                <i class="fa-solid fa-handshake"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Active Autonomous Broker Negotiations</h2>
                                <p class="text-xs text-slate-500">Real-time Model I negotiation turns with automated margin & floor compliance.</p>
                            </div>
                        </div>
                        <button type="button" @click="newNegModal = true" class="rounded-lg bg-slate-900 hover:bg-slate-800 text-white px-3 py-1.5 text-xs font-bold transition flex items-center gap-1.5">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span>New Session</span>
                        </button>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($negotiations as $neg)
                            @php
                                $lastTurn = $neg->turns->last();
                            @endphp
                            <div class="p-5 space-y-4 hover:bg-slate-50/60 transition">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-3 w-3 rounded-full {{ $neg->status === 'active' ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}" title="{{ ucfirst($neg->status) }}"></span>
                                        <span class="font-bold text-sm text-slate-900">{{ $neg->broker_name }}</span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-mono text-slate-600 uppercase">
                                            {{ $neg->channel }}
                                        </span>
                                        @if($neg->load)
                                            <span class="text-xs text-slate-400 font-mono">
                                                Load: <strong class="text-slate-800">{{ $neg->load->load_number }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                    <span class="rounded-full bg-indigo-50 border border-indigo-200 px-3 py-0.5 text-xs font-bold text-indigo-700">
                                        {{ $neg->turns->count() }} Turns Logged
                                    </span>
                                </div>

                                @if($lastTurn)
                                    <div class="rounded-xl bg-slate-50 p-4 border border-slate-200 text-xs space-y-2">
                                        <div class="flex items-center justify-between font-semibold">
                                            <span class="text-slate-600 flex items-center gap-1.5">
                                                <i class="fa-regular fa-comment-dots text-indigo-500"></i>
                                                <span>Latest Message:</span>
                                                <strong class="uppercase font-mono text-slate-900 bg-white px-2 py-0.5 rounded border border-slate-200 text-[11px]">
                                                    {{ $lastTurn->speaker }}
                                                </strong>
                                            </span>
                                            @if($lastTurn->is_floor_overridden)
                                                <span class="text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded-full font-bold border border-amber-200 text-[11px] flex items-center gap-1">
                                                    <i class="fa-solid fa-shield text-amber-600"></i>
                                                    <span>Floor Rate Overrode Broker Offer</span>
                                                </span>
                                            @endif
                                        </div>

                                        <p class="text-slate-700 italic bg-white p-3 rounded-lg border border-slate-100 text-xs leading-relaxed">
                                            "{{ $lastTurn->message_text }}"
                                        </p>

                                        <div class="grid grid-cols-3 gap-2 pt-1 font-mono text-xs">
                                            <div class="rounded-lg bg-white p-2 border border-slate-200">
                                                <span class="text-[10px] uppercase text-slate-400 block font-sans">Offered Rate</span>
                                                <span class="font-bold text-slate-800">${{ number_format($lastTurn->proposed_rate, 2) }}</span>
                                            </div>
                                            <div class="rounded-lg bg-emerald-50/70 p-2 border border-emerald-200">
                                                <span class="text-[10px] uppercase text-emerald-700 block font-sans font-semibold">AI Counter Rate</span>
                                                <span class="font-bold text-emerald-700">${{ number_format($lastTurn->counter_rate, 2) }}</span>
                                            </div>
                                            <div class="rounded-lg bg-white p-2 border border-slate-200">
                                                <span class="text-[10px] uppercase text-slate-400 block font-sans">Calculated Floor</span>
                                                <span class="font-bold text-slate-600">${{ number_format($lastTurn->floor_rate_calculated, 2) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <div class="flex items-center justify-between pt-1">
                                    <div class="text-xs text-slate-500">
                                        Session ID: <span class="font-mono text-slate-400 text-[11px]">{{ substr($neg->id, 0, 8) }}...</span>
                                    </div>
                                    <button 
                                        type="button" 
                                        @click="activeSessionId = '{{ $neg->id }}'; activeBrokerName = '{{ addslashes($neg->broker_name) }}'; testBrokerModal = true" 
                                        class="rounded-xl bg-[#101C2C] hover:bg-slate-800 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm transition flex items-center gap-1.5"
                                    >
                                        <i class="fa-solid fa-paper-plane text-xs text-[#F28C28]"></i>
                                        <span>Process Broker Turn &rarr;</span>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="py-12 text-center text-slate-400 space-y-2">
                                <i class="fa-solid fa-robot text-3xl text-slate-300"></i>
                                <p class="text-xs font-medium">No active broker negotiation sessions found.</p>
                                <button type="button" @click="newNegModal = true" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                                    + Start an Autonomous Negotiation Run
                                </button>
                            </div>
                        @endforelse
                    </div>

                    @if($negotiations->hasPages())
                        <div class="border-t border-slate-100 p-4 bg-slate-50">
                            {{ $negotiations->links() }}
                        </div>
                    @endif
                </div>

                <!-- Candidate Load Deadhead Scorer -->
                <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white font-bold text-xs">
                                <i class="fa-solid fa-route"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Load Acquisition & Deadhead Reduction Scorer</h2>
                                <p class="text-xs text-slate-500">
                                    Optimized candidate ranking for 
                                    <strong class="text-slate-800">{{ $sampleDriver->full_name ?? 'Active Fleet Driver' }}</strong>.
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-700">
                            <i class="fa-solid fa-gas-pump text-[11px]"></i>
                            <span>Deadhead Minimization</span>
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-bold text-slate-600 uppercase text-[10px] tracking-wider">
                                <tr>
                                    <th class="px-5 py-3">Rank / Composite Score</th>
                                    <th class="px-5 py-3">Load #</th>
                                    <th class="px-5 py-3">Route (Origin &rarr; Dest)</th>
                                    <th class="px-5 py-3">Deadhead Miles</th>
                                    <th class="px-5 py-3">Rate / Mile</th>
                                    <th class="px-5 py-3 text-right">Gross Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($candidateRankings as $rank => $cand)
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="px-5 py-3.5 font-bold">
                                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1 font-mono text-emerald-800 text-xs">
                                                <span class="font-bold text-emerald-700">#{{ $rank + 1 }}</span>
                                                <span class="text-slate-300">|</span>
                                                <span>{{ $cand['composite_score'] }}% Match</span>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 font-mono font-bold text-slate-900">
                                            <a href="{{ route('dispatch.board') }}" class="hover:text-indigo-600 underline decoration-slate-300">
                                                {{ $cand['load_number'] }}
                                            </a>
                                        </td>
                                        <td class="px-5 py-3.5 text-slate-700 font-medium">
                                            <div class="flex items-center gap-1.5">
                                                <span>{{ $cand['origin'] }}</span>
                                                <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                                <span>{{ $cand['destination'] }}</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3.5 font-mono font-bold {{ $cand['deadhead_miles'] > 100 ? 'text-amber-600' : 'text-emerald-600' }}">
                                            {{ number_format($cand['deadhead_miles']) }} mi
                                        </td>
                                        <td class="px-5 py-3.5 font-mono font-bold text-slate-900">
                                            ${{ number_format($cand['rate_per_mile'], 2) }}/mi
                                        </td>
                                        <td class="px-5 py-3.5 font-mono font-bold text-slate-900 text-right">
                                            ${{ number_format($cand['total_rate'], 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                            <i class="fa-solid fa-truck-moving text-2xl text-slate-300 mb-1 block"></i>
                                            <span>No unassigned candidate loads currently available for deadhead ranking.</span>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Margin & Yield Breakdown Summary -->
                <div class="rounded-2xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-scale-balanced text-[#F28C28]"></i>
                            <h2 class="text-sm font-bold text-slate-900">Deterministic Revenue & Margin Analysis</h2>
                        </div>
                        <span class="text-xs font-semibold text-slate-500">
                            {{ $metrics['loads_analyzed'] }} Active Freight Loads Evaluated
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 text-xs">
                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                            <span class="text-[11px] font-semibold uppercase text-slate-500 block">Total Freight Revenue</span>
                            <span class="text-lg font-mono font-black text-slate-900">${{ number_format($metrics['total_revenue'], 2) }}</span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3.5 border border-slate-200">
                            <span class="text-[11px] font-semibold uppercase text-slate-500 block">Est. Operating Cost</span>
                            <span class="text-lg font-mono font-black text-slate-700">${{ number_format($metrics['total_operating_cost'], 2) }}</span>
                        </div>
                        <div class="rounded-xl bg-emerald-50/70 p-3.5 border border-emerald-200">
                            <span class="text-[11px] font-semibold uppercase text-emerald-800 block">System Net Margin</span>
                            <span class="text-lg font-mono font-black text-emerald-700">${{ number_format($metrics['system_net_margin'], 2) }}</span>
                        </div>
                    </div>

                    @if(!empty($marginAnalytics['sub_margin_loads']))
                        <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50/60 p-4 space-y-2">
                            <div class="flex items-center gap-2 font-bold text-xs text-amber-900">
                                <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                                <span>Sub-Margin Loads Flagged (Below 15% Minimum Benchmark):</span>
                            </div>
                            <div class="space-y-1.5 text-xs">
                                @foreach($marginAnalytics['sub_margin_loads'] as $subLoad)
                                    <div class="flex items-center justify-between bg-white/80 p-2 rounded-lg border border-amber-200/60 font-mono">
                                        <span class="font-bold text-slate-900">{{ $subLoad['load_number'] }}</span>
                                        <span>Revenue: ${{ number_format($subLoad['revenue'], 2) }}</span>
                                        <span>Operating: ${{ number_format($subLoad['estimated_cost'], 2) }}</span>
                                        <span class="text-amber-700 font-bold">Margin: {{ $subLoad['margin_percent'] }}%</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right Col: Guardrail Audit Stream & Interactive Copilot Terminal -->
            <div class="space-y-6">
                <!-- Guardrail Events Stream -->
                <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-shield-halved text-amber-600"></i>
                            <h2 class="text-sm font-bold text-slate-900">Guardrail Audit Stream</h2>
                        </div>
                        <span class="text-[11px] font-mono font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">
                            Hard Overrides
                        </span>
                    </div>

                    <div class="space-y-3 max-h-80 overflow-y-auto pr-1 text-xs">
                        @forelse($guardrailEvents as $grd)
                            <div class="rounded-xl border border-slate-200 p-3 bg-slate-50/60 space-y-1.5 hover:bg-slate-50 transition">
                                <div class="flex items-center justify-between font-bold">
                                    <span class="text-slate-900 flex items-center gap-1.5">
                                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                        <span>{{ $grd->rule_code }}: {{ str_replace('_', ' ', $grd->action_taken) }}</span>
                                    </span>
                                    <span class="text-[10px] text-slate-400 font-normal">{{ $grd->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-[11px] text-slate-600 leading-relaxed">{{ $grd->rationale }}</p>
                                @if($grd->proposed_value && $grd->enforced_value)
                                    <div class="font-mono text-[11px] text-slate-500 flex justify-between pt-1 border-t border-slate-200/50">
                                        <span>Proposed Bid: <del class="text-rose-600">${{ number_format($grd->proposed_value, 2) }}</del></span>
                                        <span>Enforced Floor: <strong class="text-emerald-700">${{ number_format($grd->enforced_value, 2) }}</strong></span>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="py-6 text-center text-xs text-slate-400">
                                <i class="fa-solid fa-circle-check text-2xl text-emerald-500 mb-1 block"></i>
                                <span>No guardrail violation events logged. All bids are within acceptable margin parameters.</span>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Interactive TMS Copilot Terminal -->
                <div class="rounded-2xl bg-[#0B131E] p-5 shadow-2xl border border-slate-800 space-y-4 text-white" x-data="copilotChat()">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-600 font-bold text-xs text-white shadow-md">
                                <i class="fa-solid fa-brain"></i>
                            </div>
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-200">LogiMind Copilot</h2>
                                <span class="text-[10px] text-emerald-400 flex items-center gap-1 font-mono">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                    RBAC Scoped
                                </span>
                            </div>
                        </div>
                        <button type="button" @click="clearChat()" class="text-[10px] text-slate-400 hover:text-white transition">
                            Clear
                        </button>
                    </div>

                    <!-- Suggested Query Chips -->
                    <div class="flex flex-wrap gap-1.5 text-[10px]">
                        <button type="button" @click="quickQuery('What is our total revenue and outstanding AR?')" class="rounded-md bg-slate-800/80 hover:bg-slate-700 px-2 py-1 text-slate-300 border border-slate-700 transition">
                            Financial Summary
                        </button>
                        <button type="button" @click="quickQuery('How many trucks are available for dispatch?')" class="rounded-md bg-slate-800/80 hover:bg-slate-700 px-2 py-1 text-slate-300 border border-slate-700 transition">
                            Available Fleet
                        </button>
                        <button type="button" @click="quickQuery('What is the status of active loads in the fleet?')" class="rounded-md bg-slate-800/80 hover:bg-slate-700 px-2 py-1 text-slate-300 border border-slate-700 transition">
                            Active Loads
                        </button>
                    </div>

                    <!-- Chat Message Area -->
                    <div class="space-y-3 max-h-64 min-h-[160px] overflow-y-auto pr-1 text-xs" x-ref="chatBox">
                        <template x-for="msg in messages" :key="msg.id">
                            <div :class="msg.role === 'user' ? 'text-right' : 'text-left'">
                                <div 
                                    :class="msg.role === 'user' 
                                        ? 'bg-[#F28C28] text-white rounded-t-xl rounded-bl-xl inline-block p-3 max-w-[85%] font-medium text-left shadow' 
                                        : 'bg-slate-800 text-slate-200 border border-slate-700 rounded-t-xl rounded-br-xl inline-block p-3 max-w-[95%] text-left leading-relaxed shadow'"
                                >
                                    <div x-show="msg.role === 'agent'" class="text-[10px] font-bold text-indigo-400 mb-1 flex items-center gap-1 font-mono">
                                        <i class="fa-solid fa-robot"></i>
                                        <span>LOGIMIND AGENT</span>
                                    </div>
                                    <span x-text="msg.text"></span>
                                </div>
                            </div>
                        </template>
                        <div x-show="isLoading" class="text-left text-[11px] text-slate-400 italic flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-notch fa-spin text-indigo-400"></i>
                            <span>Querying verified TMS database...</span>
                        </div>
                    </div>

                    <!-- Chat Input -->
                    <form @submit.prevent="sendQuery()" class="flex gap-2 pt-2 border-t border-slate-800">
                        <input 
                            type="text" 
                            x-model="userInput" 
                            placeholder="Ask Copilot (e.g. Total revenue? Available power units?)..." 
                            class="flex-1 rounded-xl bg-slate-800/90 border border-slate-700 text-xs text-white placeholder-slate-400 px-3 py-2.5 focus:border-[#F28C28] focus:ring-1 focus:ring-[#F28C28]"
                        >
                        <button 
                            type="submit" 
                            :disabled="isLoading"
                            class="rounded-xl bg-[#F28C28] hover:bg-[#d9771e] px-3.5 py-2.5 text-xs font-bold text-white shadow-sm transition disabled:opacity-50"
                        >
                            <i class="fa-solid fa-arrow-up"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Launch Negotiation Modal -->
        <div x-show="newNegModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm" x-cloak>
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden" @click.away="newNegModal = false">
                <div class="bg-[#101C2C] p-5 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#F28C28] text-white font-bold text-xs">
                            <i class="fa-solid fa-handshake"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold">Open Broker Negotiation Session</h3>
                            <p class="text-xs text-slate-300">Model I Autonomous Rate Negotiator</p>
                        </div>
                    </div>
                    <button type="button" @click="newNegModal = false" class="text-slate-400 hover:text-white text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form action="{{ route('ai.negotiation.start') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Broker Name / Desk *</label>
                        <input type="text" name="broker_name" required placeholder="e.g. C.H. Robinson Brokerage Desk" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Target Freight Load</label>
                        <select name="load_id" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                            <option value="">Select Target Load...</option>
                            @foreach($availableLoads as $ld)
                                <option value="{{ $ld->id }}">
                                    {{ $ld->load_number }} &bull; {{ $ld->total_miles }} mi &bull; ${{ number_format($ld->base_rate, 2) }} ({{ ucfirst($ld->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Broker Email</label>
                            <input type="email" name="broker_email" placeholder="broker@chrobinson.com" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Channel</label>
                            <select name="channel" class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                                <option value="email">Email</option>
                                <option value="chat">Chat / Load Board</option>
                                <option value="edi">EDI</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="newNegModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-xl bg-[#F28C28] hover:bg-[#d9771e] px-5 py-2 text-xs font-bold text-white shadow-md transition">
                            Launch Session
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Process Broker Message Modal -->
        <div x-show="testBrokerModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm" x-cloak>
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden" @click.away="testBrokerModal = false">
                <div class="bg-[#101C2C] p-5 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white font-bold text-xs">
                            <i class="fa-solid fa-paper-plane"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold">Process Inbound Broker Offer</h3>
                            <p class="text-xs text-slate-300" x-text="'Session: ' + activeBrokerName"></p>
                        </div>
                    </div>
                    <button type="button" @click="testBrokerModal = false" class="text-slate-400 hover:text-white text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form action="{{ route('ai.negotiation.turn') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="session_id" :value="activeSessionId">

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Broker Offer Message *</label>
                        <textarea name="message" rows="3" required class="w-full rounded-xl border-slate-300 text-xs focus:ring-indigo-500 focus:border-indigo-500" placeholder="e.g. Can you cover this lane today for $1,400 flat all-in? Let me know ASAP."></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Extracted Offered Rate ($ USD)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 text-xs font-mono font-bold">$</span>
                            <input type="number" step="0.01" name="offered_rate" placeholder="1400.00" class="w-full pl-7 rounded-xl border-slate-300 text-xs font-mono font-bold focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="testBrokerModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-xl bg-slate-900 hover:bg-slate-800 px-5 py-2 text-xs font-bold text-white shadow-md transition flex items-center gap-1.5">
                            <i class="fa-solid fa-microchip text-indigo-400"></i>
                            <span>Run Model I Turn</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function copilotChat() {
            return {
                userInput: '',
                isLoading: false,
                messages: [
                    { id: 1, role: 'agent', text: 'LogiMind Autonomous Copilot active and grounded. Ask me about fleet availability, active dispatch status, or financial metrics.' }
                ],
                clearChat() {
                    this.messages = [
                        { id: Date.now(), role: 'agent', text: 'Conversation cleared. How can I assist you with fleet operations?' }
                    ];
                },
                quickQuery(queryText) {
                    this.userInput = queryText;
                    this.sendQuery();
                },
                sendQuery() {
                    const q = this.userInput.trim();
                    if (!q || this.isLoading) return;

                    this.messages.push({ id: Date.now(), role: 'user', text: q });
                    this.userInput = '';
                    this.isLoading = true;

                    this.$nextTick(() => {
                        if (this.$refs.chatBox) {
                            this.$refs.chatBox.scrollTop = this.$refs.chatBox.scrollHeight;
                        }
                    });

                    fetch('{{ route('ai.copilot.chat') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ query: q })
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.messages.push({ id: Date.now() + 1, role: 'agent', text: data.answer });
                    })
                    .catch(() => {
                        this.messages.push({ id: Date.now() + 1, role: 'agent', text: 'Error contacting AI Copilot engine. Please check system connectivity.' });
                    })
                    .finally(() => {
                        this.isLoading = false;
                        this.$nextTick(() => {
                            if (this.$refs.chatBox) {
                                this.$refs.chatBox.scrollTop = this.$refs.chatBox.scrollHeight;
                            }
                        });
                    });
                }
            };
        }
    </script>
</x-app-layout>