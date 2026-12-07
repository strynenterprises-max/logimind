<x-app-layout>

{{-- ══════════════════════════════════════════════════════════════════
     LIVE DISPATCH COMMAND BOARD — LOGIMIND TMS ENTERPRISE
══════════════════════════════════════════════════════════════════ --}}

<style>
    .dispatch-card { transition: transform 0.16s cubic-bezier(.4,0,.2,1), box-shadow 0.16s ease; }
    .dispatch-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px -4px rgba(16,28,44,.12); }
    .glass-dark { background: linear-gradient(135deg,#101C2C 0%,#162540 60%,#1a2f50 100%); }
    .section-rule::before { content:''; display:inline-block; width:3px; height:14px; background:linear-gradient(to bottom,#F28C28,#f5a84e); border-radius:9px; margin-right:8px; vertical-align:middle; }
</style>

<div class="space-y-0" x-data="dispatchBoard()">

    {{-- ═══════════════════════════════════════════════════════════════
         EXECUTIVE HEADER BANNER
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="glass-dark px-6 pt-6 pb-6 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            {{-- Brand & Breadcrumbs --}}
            <div class="flex items-center gap-4">
                <div class="relative">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#F28C28] to-[#e07d1f] flex items-center justify-center shadow-lg shadow-orange-950/30">
                        <i class="fa-solid fa-map-location-dot text-white text-lg"></i>
                    </div>
                    <span class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-emerald-400 border-2 border-[#101C2C] animate-pulse"></span>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-xs font-semibold text-white/50 mb-1">
                        <span>Operations &amp; Fleet</span>
                        <span class="text-white/30">/</span>
                        <span class="text-[#F28C28] font-bold">Live Dispatch Board</span>
                    </div>
                    <h1 class="text-xl font-black text-white tracking-tight leading-none">Live Dispatch Command Center</h1>
                    <p class="text-xs text-white/50 mt-1 font-medium">Real-time freight pipeline · Driver &amp; asset allocation · Route tracking &amp; exception alerts</p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('loads.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-white/80 hover:bg-white/10 hover:text-white transition backdrop-blur-sm">
                    <i class="fa-solid fa-truck text-white/50 text-[11px]"></i> Load Board
                </a>

                <a href="{{ route('dispatch.map') }}"
                   class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/5 px-3.5 py-2 text-xs font-bold text-white/80 hover:bg-white/10 hover:text-white transition backdrop-blur-sm">
                    <i class="fa-solid fa-satellite text-white/50 text-[11px]"></i> Live Fleet Radar
                </a>

                <a href="{{ route('dispatch.exceptions.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl border {{ $exceptionLoads->count() > 0 ? 'border-red-400/40 bg-red-500/10 text-red-300 hover:bg-red-500/20' : 'border-white/15 bg-white/5 text-white/80 hover:bg-white/10' }} px-3.5 py-2 text-xs font-bold transition backdrop-blur-sm">
                    <span class="flex h-2 w-2 rounded-full {{ $exceptionLoads->count() > 0 ? 'bg-red-500 animate-ping' : 'bg-slate-400' }}"></span>
                    <span>Transit Exceptions ({{ $exceptionLoads->count() }})</span>
                </a>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         MAIN DISPATCH WORKSPACE
    ═══════════════════════════════════════════════════════════════ --}}
    <div class="bg-[#F5F6F8] min-h-screen p-6 space-y-6">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-xs font-semibold text-emerald-800 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 p-4 text-xs text-red-900">
                <div class="flex items-center gap-2 font-bold mb-1">
                    <i class="fa-solid fa-triangle-exclamation text-red-600 text-sm"></i>
                    <span>Dispatch Conflict / Safety Compliance Alert:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-red-800 pl-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ── SECTION 1: DISPATCH OVERVIEW KPIS ────────────────────── --}}
        <div>
            <p class="section-rule text-xs font-bold uppercase tracking-widest text-slate-500 mb-3">Pipeline Status</p>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                
                {{-- Planned --}}
                <div class="rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-blue-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white shadow-sm shadow-blue-200">
                            <i class="fa-solid fa-calendar-check text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Planned</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ $plannedLoads->count() }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Unassigned Loads</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Ready for asset allocation</p>
                </div>

                {{-- Assigned / Staged --}}
                <div class="rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-teal-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-teal-500 to-teal-600 flex items-center justify-center text-white shadow-sm shadow-teal-200">
                            <i class="fa-solid fa-user-check text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold text-teal-700 bg-teal-50 border border-teal-100 px-2 py-0.5 rounded-full uppercase tracking-wider">Staged</span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ $assignedLoads->count() }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Assigned &amp; Pre-Tripped</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Awaiting departure dispatch</p>
                </div>

                {{-- Dispatched & Rolling --}}
                <div class="rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-[#F28C28]/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#F28C28] to-[#e07d1f] flex items-center justify-center text-white shadow-sm shadow-orange-200">
                            <i class="fa-solid fa-truck-fast text-sm"></i>
                        </div>
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-[#F28C28] bg-orange-50 border border-orange-100 px-2 py-0.5 rounded-full uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#F28C28] animate-ping"></span> Rolling
                        </span>
                    </div>
                    <p class="text-3xl font-black text-slate-900 tracking-tight leading-none">{{ $dispatchedLoads->count() }}</p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">In Transit on Road</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">Live GPS telemetry streaming</p>
                </div>

                {{-- Exceptions --}}
                <div class="rounded-2xl bg-white border border-slate-100 p-5 shadow-sm relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-16 h-16 bg-red-500/5 rounded-bl-full"></div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="w-9 h-9 rounded-xl {{ $exceptionLoads->count() > 0 ? 'bg-gradient-to-br from-red-500 to-red-600 text-white shadow-red-200' : 'bg-slate-100 text-slate-400' }} flex items-center justify-center shadow-sm">
                            <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                        </div>
                        <span class="text-[10px] font-bold {{ $exceptionLoads->count() > 0 ? 'text-red-700 bg-red-50 border-red-200' : 'text-emerald-700 bg-emerald-50 border-emerald-100' }} border px-2 py-0.5 rounded-full uppercase tracking-wider">
                            {{ $exceptionLoads->count() > 0 ? 'Active' : 'Clear' }}
                        </span>
                    </div>
                    <p class="text-3xl font-black font-mono {{ $exceptionLoads->count() > 0 ? 'text-red-600' : 'text-slate-900' }} tracking-tight leading-none">
                        {{ $exceptionLoads->count() }}
                    </p>
                    <p class="text-xs font-semibold text-slate-500 mt-1.5">Transit Exceptions</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $exceptionLoads->count() > 0 ? 'Immediate resolution needed' : 'All lanes on schedule' }}</p>
                </div>

            </div>
        </div>

        {{-- ── SECTION 2: SEARCH & FILTER TOOLBAR ────────────────────── --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative flex-1 max-w-md">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input 
                    type="text" 
                    x-model="searchQuery" 
                    placeholder="Search load #, driver, tractor, customer, city..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-9 pr-4 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-[#F28C28] focus:bg-white focus:outline-none transition"
                >
            </div>

            <div class="flex items-center gap-3 text-xs text-slate-500">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span> Planned
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-teal-500"></span> Staged
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-[#F28C28]"></span> Rolling
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span> Alert
                </span>
            </div>
        </div>

        {{-- ── SECTION 3: 4-COLUMN KANBAN DISPATCH PIPELINE ───────────── --}}
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5 items-start">
            
            {{-- ─────────────────────────────────────────────
                 COLUMN 1: PLANNED & BOOKED (UNASSIGNED)
            ──────────────────────────────────────────────── --}}
            <div class="rounded-2xl bg-slate-100/70 border border-slate-200/80 p-4 flex flex-col space-y-3">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">Planned &amp; Booked</h2>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-slate-700 shadow-2xs border border-slate-200/60">
                        {{ $plannedLoads->count() }}
                    </span>
                </div>

                <div class="space-y-3 overflow-y-auto max-h-[750px] pr-1">
                    @forelse($plannedLoads as $load)
                        @php
                            $origin = $load->pickupStop();
                            $dest = $load->deliveryStop();
                        @endphp
                        <div class="dispatch-card rounded-2xl bg-white p-4 shadow-sm border border-slate-200/90 space-y-3"
                             x-show="matchesSearch('{{ strtolower($load->load_number.' '.($load->customer->name ?? '').' '.($origin->city ?? '').' '.($dest->city ?? '').' '.$load->equipment_type) }}')">
                            
                            {{-- Header --}}
                            <div class="flex items-center justify-between">
                                <a href="{{ route('loads.show', $load) }}" class="font-mono text-xs font-black text-[#101C2C] hover:text-[#F28C28] transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-file-lines text-[10px] text-slate-400"></i>
                                    <span>{{ $load->load_number }}</span>
                                </a>
                                <span class="rounded-full bg-blue-50 border border-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-700 uppercase tracking-wider">
                                    {{ $load->status }}
                                </span>
                            </div>

                            {{-- Shipper Customer --}}
                            <div>
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $load->customer->name ?? 'Direct Shipper' }}</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">{{ $load->equipment_type }} · {{ number_format($load->total_miles) }} miles</p>
                            </div>

                            {{-- Route Origin -> Destination --}}
                            <div class="rounded-xl bg-slate-50 p-2.5 border border-slate-100 text-xs space-y-1.5">
                                <div class="flex items-center gap-2 text-slate-800 font-semibold truncate">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                    <span class="truncate">{{ $origin ? "{$origin->city}, {$origin->state}" : 'Origin TBD' }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-slate-800 font-semibold truncate">
                                    <span class="w-2 h-2 rounded-full bg-[#F28C28] shrink-0"></span>
                                    <span class="truncate">{{ $dest ? "{$dest->city}, {$dest->state}" : 'Destination TBD' }}</span>
                                </div>
                            </div>

                            {{-- Rate & Action Button --}}
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                <span class="font-black text-xs text-slate-900">${{ number_format($load->total_rate, 2) }}</span>
                                <button 
                                    type="button" 
                                    @click="openAssignModal('{{ $load->id }}', '{{ $load->load_number }}', '{{ addslashes($load->customer->name ?? '') }}')"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#101C2C] to-[#1e3550] px-3 py-1.5 text-xs font-bold text-white hover:opacity-90 shadow-sm transition"
                                >
                                    <i class="fa-solid fa-user-plus text-[10px] text-[#F28C28]"></i>
                                    <span>Assign Assets</span>
                                </button>
                            </div>

                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <i class="fa-solid fa-inbox text-slate-300 text-2xl mb-2 block"></i>
                            <p class="text-xs font-semibold text-slate-400">No planned freight awaiting assignment</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ─────────────────────────────────────────────
                 COLUMN 2: ASSIGNED / STAGED
            ──────────────────────────────────────────────── --}}
            <div class="rounded-2xl bg-slate-100/70 border border-slate-200/80 p-4 flex flex-col space-y-3">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">Assigned / Staged</h2>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-slate-700 shadow-2xs border border-slate-200/60">
                        {{ $assignedLoads->count() }}
                    </span>
                </div>

                <div class="space-y-3 overflow-y-auto max-h-[750px] pr-1">
                    @forelse($assignedLoads as $load)
                        @php
                            $origin = $load->pickupStop();
                            $dest = $load->deliveryStop();
                        @endphp
                        <div class="dispatch-card rounded-2xl bg-white p-4 shadow-sm border border-slate-200/90 space-y-3"
                             x-show="matchesSearch('{{ strtolower($load->load_number.' '.($load->driver->full_name ?? '').' '.($load->truck->unit_number ?? '').' '.($origin->city ?? '').' '.($dest->city ?? '')) }}')">
                            
                            {{-- Header --}}
                            <div class="flex items-center justify-between">
                                <a href="{{ route('loads.show', $load) }}" class="font-mono text-xs font-black text-[#101C2C] hover:text-[#F28C28] transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-file-lines text-[10px] text-slate-400"></i>
                                    <span>{{ $load->load_number }}</span>
                                </a>
                                <span class="rounded-full bg-teal-50 border border-teal-100 px-2 py-0.5 text-[10px] font-bold text-teal-700 uppercase tracking-wider">
                                    Staged
                                </span>
                            </div>

                            {{-- Driver & Truck Unit --}}
                            <div class="rounded-xl bg-teal-50/50 p-2.5 border border-teal-100/70 text-xs space-y-1">
                                <div class="flex items-center gap-2 font-bold text-slate-900">
                                    <div class="w-5 h-5 rounded-full bg-teal-600 text-white flex items-center justify-center text-[10px]">
                                        <i class="fa-solid fa-id-card"></i>
                                    </div>
                                    <span class="truncate">{{ $load->driver->full_name ?? 'Assigned Driver' }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 pl-7 flex items-center gap-2">
                                    <span>Truck: <strong class="text-slate-800 font-mono">#{{ $load->truck->unit_number ?? 'TBD' }}</strong></span>
                                    <span>·</span>
                                    <span>Trailer: <strong class="text-slate-800 font-mono">#{{ $load->trailer->unit_number ?? 'TBD' }}</strong></span>
                                </div>
                            </div>

                            {{-- Route --}}
                            <div class="text-xs text-slate-700 space-y-1">
                                <div class="truncate text-[11px] text-slate-500">
                                    {{ $origin ? "{$origin->city}, {$origin->state}" : 'Origin' }} → {{ $dest ? "{$dest->city}, {$dest->state}" : 'Dest' }}
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-400">
                                    <span>{{ $load->customer->name ?? '' }}</span>
                                    <span class="font-bold text-slate-800">${{ number_format($load->total_rate, 2) }}</span>
                                </div>
                            </div>

                            {{-- Actions --}}
                            <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
                                <form action="{{ route('loads.status', $load) }}" method="POST" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="status" value="dispatched">
                                    <input type="hidden" name="reason" value="Dispatched via Live Dispatch Board">
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#F28C28] py-1.5 text-xs font-bold text-white shadow-sm hover:bg-[#e07d1f] transition">
                                        <i class="fa-solid fa-play text-[9px]"></i>
                                        <span>Dispatch</span>
                                    </button>
                                </form>
                                <form action="{{ route('dispatch.revert', $load) }}" method="POST">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Revert load back to Planned?')" class="rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-500 hover:bg-slate-50 transition" title="Revert assignment">
                                        <i class="fa-solid fa-arrow-rotate-left text-[10px]"></i>
                                    </button>
                                </form>
                            </div>

                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <i class="fa-solid fa-truck-ramp-box text-slate-300 text-2xl mb-2 block"></i>
                            <p class="text-xs font-semibold text-slate-400">No staged loads pending departure</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ─────────────────────────────────────────────
                 COLUMN 3: DISPATCHED & ROLLING (IN TRANSIT)
            ──────────────────────────────────────────────── --}}
            <div class="rounded-2xl bg-slate-100/70 border border-slate-200/80 p-4 flex flex-col space-y-3">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#F28C28] animate-ping"></span>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">Dispatched &amp; Rolling</h2>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-slate-700 shadow-2xs border border-slate-200/60">
                        {{ $dispatchedLoads->count() }}
                    </span>
                </div>

                <div class="space-y-3 overflow-y-auto max-h-[750px] pr-1">
                    @forelse($dispatchedLoads as $load)
                        @php
                            $lastPing = $load->trackingEvents->first();
                            $origin = $load->pickupStop();
                            $dest = $load->deliveryStop();
                        @endphp
                        <div class="dispatch-card rounded-2xl bg-white p-4 shadow-sm border border-slate-200/90 space-y-3"
                             x-show="matchesSearch('{{ strtolower($load->load_number.' '.($load->driver->full_name ?? '').' '.($load->truck->unit_number ?? '')) }}')">
                            
                            {{-- Header --}}
                            <div class="flex items-center justify-between">
                                <a href="{{ route('loads.show', $load) }}" class="font-mono text-xs font-black text-[#101C2C] hover:text-[#F28C28] transition flex items-center gap-1.5">
                                    <i class="fa-solid fa-satellite text-[10px] text-[#F28C28]"></i>
                                    <span>{{ $load->load_number }}</span>
                                </a>
                                <span class="rounded-full bg-orange-50 border border-orange-100 px-2 py-0.5 text-[10px] font-bold text-orange-800 capitalize">
                                    {{ str_replace('_', ' ', $load->status) }}
                                </span>
                            </div>

                            {{-- Driver & Truck Unit --}}
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $load->driver->full_name ?? 'Driver' }}</p>
                                <p class="text-[11px] text-slate-500 font-mono mt-0.5">Unit #{{ $load->truck->unit_number ?? '—' }} · {{ $load->customer->name ?? '' }}</p>
                            </div>

                            {{-- Telemetry Radar Ping --}}
                            <div class="rounded-xl bg-slate-50 p-2.5 border border-slate-100 text-[11px] text-slate-600 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-slate-700 flex items-center gap-1.5">
                                        <i class="fa-solid fa-location-dot text-emerald-500 text-[10px]"></i> Last GPS Ping:
                                    </span>
                                    <span class="font-mono font-bold text-slate-800">{{ $lastPing ? $lastPing->recorded_at->diffForHumans() : 'No recent fix' }}</span>
                                </div>
                                @if($lastPing)
                                    <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono pt-0.5">
                                        <span>Speed: <strong class="text-slate-700">{{ number_format($lastPing->speed_mph) }} mph</strong></span>
                                        <span>{{ number_format($lastPing->latitude, 3) }}, {{ number_format($lastPing->longitude, 3) }}</span>
                                    </div>
                                @endif
                            </div>

                            {{-- Actions --}}
                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                                <a href="{{ route('loads.show', $load) }}" class="text-xs font-bold text-[#101C2C] hover:text-[#F28C28] transition flex items-center gap-1">
                                    <span>Lifecycle</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                                <a href="{{ route('dispatch.map') }}?load_id={{ $load->id }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-500 hover:text-slate-800 transition">
                                    <i class="fa-solid fa-map-pin text-[10px] text-slate-400"></i> Locate Map
                                </a>
                            </div>

                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <i class="fa-solid fa-truck-fast text-slate-300 text-2xl mb-2 block"></i>
                            <p class="text-xs font-semibold text-slate-400">No power units currently rolling on road</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ─────────────────────────────────────────────
                 COLUMN 4: EXCEPTIONS & DELAYS
            ──────────────────────────────────────────────── --}}
            <div class="rounded-2xl bg-rose-50/60 border border-rose-200/80 p-4 flex flex-col space-y-3">
                <div class="flex items-center justify-between px-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-rose-950">Exceptions &amp; Delays</h2>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-bold text-red-700 shadow-2xs border border-rose-200">
                        {{ $exceptionLoads->count() }}
                    </span>
                </div>

                <div class="space-y-3 overflow-y-auto max-h-[750px] pr-1">
                    @forelse($exceptionLoads as $load)
                        @php
                            $openExc = $load->transitExceptions->first();
                        @endphp
                        <div class="dispatch-card rounded-2xl bg-white p-4 shadow-sm border border-red-200 space-y-2.5"
                             x-show="matchesSearch('{{ strtolower($load->load_number.' '.($load->driver->full_name ?? '').' '.($openExc->exception_type ?? '')) }}')">
                            
                            {{-- Header --}}
                            <div class="flex items-center justify-between">
                                <a href="{{ route('loads.show', $load) }}" class="font-mono text-xs font-black text-red-700 hover:underline">
                                    {{ $load->load_number }}
                                </a>
                                <span class="rounded-full bg-red-100 border border-red-200 px-2 py-0.5 text-[10px] font-bold text-red-800 uppercase">
                                    {{ $openExc->exception_type ?? 'Exception' }}
                                </span>
                            </div>

                            {{-- Description --}}
                            <p class="text-xs text-slate-800 font-medium leading-relaxed">
                                {{ $openExc->description ?? 'Transit delay or critical alert recorded. Immediate dispatcher review required.' }}
                            </p>

                            <div class="text-[11px] text-slate-500 flex items-center justify-between">
                                <span>Driver: <strong class="text-slate-700">{{ $load->driver->full_name ?? 'Unassigned' }}</strong></span>
                                <span class="text-slate-400 font-mono">{{ $openExc?->created_at?->diffForHumans() }}</span>
                            </div>

                            {{-- Actions --}}
                            <div class="pt-2 border-t border-rose-100 flex items-center justify-between">
                                <a href="{{ route('dispatch.exceptions.index') }}" class="text-xs font-bold text-red-700 hover:text-red-900 transition flex items-center gap-1">
                                    <span>Resolve in Log</span> <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                                <a href="{{ route('loads.show', $load) }}" class="text-xs text-slate-500 hover:text-slate-800 transition">
                                    Inspect Load
                                </a>
                            </div>

                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <i class="fa-solid fa-circle-check text-emerald-400 text-2xl mb-2 block"></i>
                            <p class="text-xs font-bold text-slate-600">Zero active exceptions</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Fleet operations running on schedule</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- ═══════════════════════════════════════════════════════════
             MODAL: DRIVER & ASSET DISPATCH ALLOCATION (SCR-051)
        ═══════════════════════════════════════════════════════════════ --}}
        <div x-show="assignModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#101C2C]/70 backdrop-blur-xs" x-cloak>
            <div class="w-full max-w-xl rounded-2xl bg-white shadow-2xl overflow-hidden ring-1 ring-black/5 space-y-0" @click.away="assignModal = false">
                
                {{-- Modal Header Banner --}}
                <div class="glass-dark px-6 py-5 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#F28C28] to-[#e07d1f] flex items-center justify-center text-white shadow-sm">
                            <i class="fa-solid fa-id-card text-sm"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-black text-white">Driver &amp; Equipment Allocation</h3>
                            <p class="text-xs text-white/50 mt-0.5">
                                Assigning crew and assets to load <strong class="font-mono text-[#F28C28]" x-text="selectedLoadNumber"></strong>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="assignModal = false" class="text-white/50 hover:text-white p-1 rounded-lg transition">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                {{-- Assignment Form --}}
                <form action="{{ route('dispatch.assign') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="load_id" :value="selectedLoadId">

                    {{-- Driver Selection --}}
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Assigned Qualified Driver <span class="text-red-500">*</span>
                        </label>
                        <select name="driver_id" required class="w-full rounded-xl border border-slate-300 p-2.5 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none">
                            <option value="">Select Qualified Driver...</option>
                            @foreach($availableDrivers as $driver)
                                @php $isCleared = $driver->isComplianceValid(); @endphp
                                <option value="{{ $driver->id }}">
                                    {{ $driver->full_name }} ({{ str_replace('_', ' ', $driver->driver_type) }}) · {{ $isCleared ? '✓ Cleared & Qualified' : '⚠ Compliance Alert: Expired CDL/Med' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tractor & Trailer Selection --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Power Unit (Tractor)
                            </label>
                            <select name="truck_id" class="w-full rounded-xl border border-slate-300 p-2.5 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none">
                                <option value="">Select Power Unit...</option>
                                @foreach($availableTrucks as $truck)
                                    <option value="{{ $truck->id }}">
                                        Unit #{{ $truck->unit_number }} ({{ $truck->make }} {{ $truck->model }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Trailer Unit
                            </label>
                            <select name="trailer_id" class="w-full rounded-xl border border-slate-300 p-2.5 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none">
                                <option value="">Select Trailer Unit...</option>
                                @foreach($availableTrailers as $trailer)
                                    <option value="{{ $trailer->id }}">
                                        Trailer #{{ $trailer->unit_number }} ({{ $trailer->trailer_type }} - {{ $trailer->length_feet }}')
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Dispatch Flags & Toggles --}}
                    <div class="space-y-3 pt-2">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                                <input type="checkbox" name="dispatch_immediately" value="1" class="rounded border-slate-300 text-[#F28C28] focus:ring-[#F28C28]">
                                <span>Dispatch Immediately (Move to Rolling)</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                                <input type="checkbox" name="is_team_driver" value="1" class="rounded border-slate-300 text-[#F28C28] focus:ring-[#F28C28]">
                                <span>Team Co-Driver Operation</span>
                            </label>
                        </div>

                        {{-- Safety Override --}}
                        <div class="rounded-xl bg-amber-50 p-3.5 border border-amber-200/80 space-y-1.5">
                            <label class="block text-xs font-bold text-amber-950 uppercase tracking-wider">
                                Supervisor Safety Override Reason
                            </label>
                            <p class="text-[11px] text-amber-800 leading-relaxed">
                                Required only if overriding driver HOS or medical certification alerts. Action is recorded permanently on the platform safety ledger.
                            </p>
                            <input 
                                type="text" 
                                name="safety_override_reason" 
                                placeholder="e.g. State agency CDL renewal confirmation verified on file"
                                class="w-full rounded-xl border border-amber-300 bg-white p-2 text-xs text-slate-800 focus:border-[#F28C28] focus:outline-none"
                            >
                        </div>
                    </div>

                    {{-- Footer Actions --}}
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button 
                            type="button" 
                            @click="assignModal = false" 
                            class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Cancel
                        </button>
                        <button 
                            type="submit" 
                            class="rounded-xl bg-gradient-to-r from-[#101C2C] to-[#1e3550] px-5 py-2 text-xs font-bold text-white shadow-lg hover:opacity-95 transition"
                        >
                            <i class="fa-solid fa-check text-[#F28C28] mr-1.5"></i> Confirm &amp; Assign Assets
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>

</div>

<script>
    function dispatchBoard() {
        return {
            assignModal: false,
            searchQuery: '',
            selectedLoadId: '',
            selectedLoadNumber: '',
            selectedCustomer: '',
            openAssignModal(id, loadNumber, customer) {
                this.selectedLoadId = id;
                this.selectedLoadNumber = loadNumber;
                this.selectedCustomer = customer;
                this.assignModal = true;
            },
            matchesSearch(haystack) {
                if (!this.searchQuery) return true;
                return haystack.includes(this.searchQuery.toLowerCase().trim());
            }
        };
    }
</script>
</x-app-layout>
