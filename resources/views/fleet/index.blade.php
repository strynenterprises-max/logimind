<x-app-layout>
    <div class="space-y-6" x-data="{
        tab: '{{ $activeTab ?? 'trucks' }}',
        inspectModal: false,
        inspectedAsset: null,
        copyToast: false,

        openInspector(asset) {
            this.inspectedAsset = asset;
            this.inspectModal = true;
        },
        copyText(text) {
            navigator.clipboard.writeText(text);
            this.copyToast = true;
            setTimeout(() => { this.copyToast = false; }, 2000);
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
                        <span>Asset &amp; Equipment Management</span>
                        <span class="text-slate-600">/</span>
                        <span class="text-slate-200">Fleet Asset Register</span>
                        <span class="ml-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            DOT &amp; FMCSA COMPLIANCE MONITORED
                        </span>
                    </div>

                    <h1 class="text-2xl lg:text-3xl font-black tracking-tight text-white flex items-center gap-3">
                        <i class="fa-solid fa-truck-front text-[#F28C28]"></i>
                        Enterprise Fleet Asset Register
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Centralized power unit, tractor, and trailer lifecycle management with odometer telemetry, driver assignments, and automated DOT inspection &amp; registration tracking.
                    </p>
                </div>

                <!-- Action Controls & Tenant Switcher -->
                <div class="flex flex-wrap items-center gap-3">
                    @if($isSuperAdmin && $organizations->count() > 0)
                        <form method="GET" action="{{ route('fleet.index') }}" class="flex items-center gap-2">
                            <input type="hidden" name="tab" :value="tab">
                            <label for="fleet_org_select" class="text-xs text-slate-300 font-semibold whitespace-nowrap">Carrier Scope:</label>
                            <select id="fleet_org_select" name="organization_id" onchange="this.form.submit()" class="rounded-xl bg-slate-900/90 border border-slate-700 text-xs text-white px-3 py-2 focus:ring-2 focus:ring-[#F28C28] focus:border-transparent">
                                <option value="">Platform Wide (All Tenants)</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ $selectedOrgId == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <a :href="'{{ route('fleet.index') }}?' + new URLSearchParams({
                        ...@json(request()->except(['export', 'page'])),
                        export: tab === 'trucks' ? 'trucks_csv' : 'trailers_csv'
                    }).toString()" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-slate-200 shadow-sm transition">
                        <i class="fa-solid fa-file-csv text-emerald-400"></i>
                        <span x-text="tab === 'trucks' ? 'Export Trucks CSV' : 'Export Trailers CSV'"></span>
                    </a>

                    @canPermission('fleet.trailer.create')
                        <a href="{{ route('fleet.trailers.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition">
                            <i class="fa-solid fa-trailer text-indigo-400"></i>
                            <span>+ Register Trailer</span>
                        </a>
                    @endcanPermission

                    @canPermission('fleet.truck.create')
                        <a href="{{ route('fleet.trucks.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] text-white px-5 py-2.5 text-xs font-bold shadow-lg shadow-[#F28C28]/25 transition">
                            <i class="fa-solid fa-plus"></i>
                            <span>+ Register Truck</span>
                        </a>
                    @endcanPermission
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

        @if($metrics['expiring_compliance_count'] > 0)
            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-900 flex flex-wrap items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-2.5 font-semibold">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 text-base"></i>
                    <span>
                        Compliance Attention Required: <strong>{{ $metrics['expiring_compliance_count'] }} fleet unit(s)</strong> have missing, expired, or within-30-day annual inspection / registration dates.
                    </span>
                </div>
                <a href="{{ route('maintenance.schedules.index') }}" class="rounded-lg bg-amber-600 hover:bg-amber-700 text-white px-3.5 py-1.5 text-xs font-bold transition shadow-xs">
                    Open Maintenance Schedules &rarr;
                </a>
            </div>
        @endif

        <!-- Executive KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Power Units & Tractors -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Power Units &amp; Tractors</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <i class="fa-solid fa-truck-front text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-slate-900">{{ $metrics['total_trucks'] }}</span>
                    <span class="text-xs font-medium text-slate-400">total units</span>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        {{ $metrics['available_trucks'] }} Available
                    </span>
                    <span class="text-slate-400 font-mono">{{ $metrics['active_on_load_trucks'] }} Rolling</span>
                </div>
            </div>

            <!-- Fleet Utilization -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Power Unit Utilization</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-gauge-high text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-emerald-600">{{ number_format($metrics['fleet_utilization_pct'], 1) }}%</span>
                    <span class="text-xs font-medium text-slate-400">active deployment</span>
                </div>
                <div class="mt-3 w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ min(100, $metrics['fleet_utilization_pct']) }}%"></div>
                </div>
            </div>

            <!-- Shop & Out-of-Service -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Maintenance &amp; OOS</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <i class="fa-solid fa-wrench text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight {{ $metrics['shop_or_oos_trucks'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $metrics['shop_or_oos_trucks'] }}</span>
                    <span class="text-xs font-medium text-slate-400">units off-road</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-slate-500 font-medium">
                    <i class="fa-solid fa-screwdriver-wrench text-[11px] text-amber-500"></i>
                    <span>In shop maintenance or OOS hold</span>
                </div>
            </div>

            <!-- Trailers & Compliance -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Trailers &amp; Chassis</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i class="fa-solid fa-trailer text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-slate-900">{{ $metrics['total_trailers'] }}</span>
                    <span class="text-xs font-medium text-slate-400">registered assets</span>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-emerald-600 font-bold">{{ $metrics['available_trailers'] }} Ready</span>
                    <span class="font-semibold {{ $metrics['expiring_compliance_count'] > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                        {{ $metrics['expiring_compliance_count'] }} Compliance Alerts
                    </span>
                </div>
            </div>
        </div>

        <!-- Tab Controls & Search Toolbar -->
        <div class="space-y-4">
            <!-- Premium Pill Tabs -->
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-3">
                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        @click="tab = 'trucks'" 
                        :class="tab === 'trucks' ? 'bg-[#101C2C] text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'" 
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                    >
                        <i class="fa-solid fa-truck-front" :class="tab === 'trucks' ? 'text-[#F28C28]' : 'text-slate-400'"></i>
                        <span>Power Units &amp; Tractors</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-mono" :class="tab === 'trucks' ? 'bg-slate-800 text-slate-200' : 'bg-slate-100 text-slate-600'">
                            {{ $trucks->total() }}
                        </span>
                    </button>

                    <button 
                        type="button" 
                        @click="tab = 'trailers'" 
                        :class="tab === 'trailers' ? 'bg-[#101C2C] text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'" 
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold transition"
                    >
                        <i class="fa-solid fa-trailer" :class="tab === 'trailers' ? 'text-[#F28C28]' : 'text-slate-400'"></i>
                        <span>Trailers &amp; Chassis</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-mono" :class="tab === 'trailers' ? 'bg-slate-800 text-slate-200' : 'bg-slate-100 text-slate-600'">
                            {{ $trailers->total() }}
                        </span>
                    </button>
                </div>

                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('maintenance.work_orders.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <i class="fa-solid fa-clipboard-list text-indigo-500"></i>
                        <span>Work Orders</span>
                    </a>
                    <a href="{{ route('maintenance.schedules.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <i class="fa-solid fa-calendar-check text-emerald-500"></i>
                        <span>PM Schedules</span>
                    </a>
                </div>
            </div>

            <!-- Search & Filter Bar -->
            <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
                <form method="GET" action="{{ route('fleet.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <input type="hidden" name="tab" :value="tab">
                    @if($isSuperAdmin && $selectedOrgId)
                        <input type="hidden" name="organization_id" value="{{ $selectedOrgId }}">
                    @endif

                    <div class="lg:col-span-2 relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs"></i>
                        </div>
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}" 
                            placeholder="Search Unit #, VIN, Make, Model, Plate, Driver..." 
                            class="w-full pl-9 rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]"
                        >
                    </div>

                    <div>
                        <select name="status" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                            <option value="">All Operational Statuses</option>
                            <option value="available" {{ request('status') === 'available' ? 'selected' : '' }}>Available</option>
                            <option value="assigned" {{ request('status') === 'assigned' ? 'selected' : '' }}>Assigned</option>
                            <option value="in_service" {{ request('status') === 'in_service' ? 'selected' : '' }}>In Service</option>
                            <option value="in_maintenance" {{ request('status') === 'in_maintenance' ? 'selected' : '' }}>In Maintenance</option>
                            <option value="out_of_service" {{ request('status') === 'out_of_service' ? 'selected' : '' }}>Out of Service</option>
                            <option value="retired" {{ request('status') === 'retired' ? 'selected' : '' }}>Retired</option>
                        </select>
                    </div>

                    <div>
                        <select name="equipment_type" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                            <option value="">All Equipment Types</option>
                            <optgroup label="Power Units / Tractors">
                                <option value="semi_tractor" {{ request('equipment_type') === 'semi_tractor' ? 'selected' : '' }}>Semi Tractor</option>
                                <option value="sleeper" {{ request('equipment_type') === 'sleeper' ? 'selected' : '' }}>Sleeper Cab</option>
                                <option value="day_cab" {{ request('equipment_type') === 'day_cab' ? 'selected' : '' }}>Day Cab</option>
                                <option value="box_truck" {{ request('equipment_type') === 'box_truck' ? 'selected' : '' }}>Box Truck</option>
                                <option value="hotshot" {{ request('equipment_type') === 'hotshot' ? 'selected' : '' }}>Hotshot</option>
                            </optgroup>
                            <optgroup label="Trailers / Chassis">
                                <option value="dry_van" {{ request('equipment_type') === 'dry_van' ? 'selected' : '' }}>Dry Van</option>
                                <option value="reefer" {{ request('equipment_type') === 'reefer' ? 'selected' : '' }}>Reefer</option>
                                <option value="flatbed" {{ request('equipment_type') === 'flatbed' ? 'selected' : '' }}>Flatbed</option>
                                <option value="step_deck" {{ request('equipment_type') === 'step_deck' ? 'selected' : '' }}>Step Deck</option>
                                <option value="lowboy" {{ request('equipment_type') === 'lowboy' ? 'selected' : '' }}>Lowboy</option>
                                <option value="tanker" {{ request('equipment_type') === 'tanker' ? 'selected' : '' }}>Tanker</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white py-2 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-filter text-[10px]"></i>
                            <span>Filter Fleet</span>
                        </button>
                        @if(request()->hasAny(['search', 'status', 'equipment_type']))
                            <a href="{{ route('fleet.index', ['tab' => $activeTab]) }}" class="rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-2 text-xs font-bold transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <!-- Trucks Table Tab -->
        <div x-show="tab === 'trucks'" class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/80 font-bold text-slate-600 uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="px-5 py-4">Unit # / VIN</th>
                            <th class="px-5 py-4">Vehicle Specs &amp; Plate</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4">Assigned Driver</th>
                            <th class="px-5 py-4">Odometer</th>
                            <th class="px-5 py-4">DOT &amp; Reg Compliance</th>
                            <th class="px-5 py-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($trucks as $truck)
                            @php
                                $truckStatusConfig = match($truck->status) {
                                    'available' => ['bg' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'icon' => 'fa-solid fa-circle-check'],
                                    'assigned', 'in_service' => ['bg' => 'bg-blue-50 text-blue-800 border-blue-200', 'icon' => 'fa-solid fa-truck-fast'],
                                    'in_maintenance' => ['bg' => 'bg-amber-50 text-amber-800 border-amber-200', 'icon' => 'fa-solid fa-wrench'],
                                    'out_of_service' => ['bg' => 'bg-rose-100 text-rose-800 border-rose-300 animate-pulse', 'icon' => 'fa-solid fa-ban'],
                                    default => ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => 'fa-solid fa-circle']
                                };

                                $inspDate = $truck->annual_inspection_expiration_date;
                                $inspExpired = $inspDate && $inspDate->isPast();
                                $inspSoon = $inspDate && !$inspExpired && $inspDate->diffInDays(now()) <= 30;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition group">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('fleet.trucks.show', $truck) }}" class="font-mono font-black text-sm text-[#101C2C] hover:text-[#F28C28] transition">
                                            #{{ $truck->unit_number }}
                                        </a>
                                        <button type="button" @click="copyText('{{ $truck->unit_number }}')" title="Copy Unit #" class="text-slate-400 hover:text-slate-700 opacity-0 group-hover:opacity-100 transition">
                                            <i class="fa-regular fa-copy text-[11px]"></i>
                                        </button>
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                        VIN: {{ $truck->vin }}
                                    </div>
                                    @if($isSuperAdmin && $truck->organization)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                <i class="fa-solid fa-building text-[9px] text-slate-400"></i>
                                                {{ Str::limit($truck->organization->name, 16) }}
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900">
                                        {{ $truck->year }} {{ $truck->make }} {{ $truck->model }}
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                        <span class="capitalize rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-700">
                                            {{ str_replace('_', ' ', $truck->truck_type) }}
                                        </span>
                                        <span class="uppercase font-mono text-[10px] rounded bg-indigo-50 text-indigo-700 px-1.5 py-0.5 font-bold">
                                            {{ $truck->fuel_type }}
                                        </span>
                                        @if($truck->license_plate)
                                            <span class="font-mono text-slate-400">
                                                &bull; {{ $truck->license_plate }} ({{ $truck->license_plate_state }})
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-bold capitalize {{ $truckStatusConfig['bg'] }}">
                                        <i class="{{ $truckStatusConfig['icon'] }} text-[10px]"></i>
                                        <span>{{ str_replace('_', ' ', $truck->status) }}</span>
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    @if($truck->assignedDriver)
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#101C2C] text-white font-bold text-[10px]">
                                                {{ substr($truck->assignedDriver->first_name, 0, 1) }}{{ substr($truck->assignedDriver->last_name, 0, 1) }}
                                            </span>
                                            <div>
                                                <div class="font-bold text-slate-900">{{ $truck->assignedDriver->full_name }}</div>
                                                <div class="text-[10px] text-slate-400 font-mono">CDL Active</div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                                            Unassigned
                                        </span>
                                    @endif
                                </td>

                                <td class="px-5 py-4 font-mono font-bold text-slate-900">
                                    {{ number_format($truck->current_odometer) }} <span class="text-slate-400 font-normal text-[11px]">mi</span>
                                </td>

                                <td class="px-5 py-4">
                                    @if(!$inspDate)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-rose-50 border border-rose-200 px-2 py-0.5 text-[11px] font-bold text-rose-700">
                                            <i class="fa-solid fa-circle-xmark text-[10px]"></i>
                                            <span>Inspection Missing</span>
                                        </span>
                                    @elseif($inspExpired)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-rose-100 border border-rose-300 px-2 py-0.5 text-[11px] font-bold text-rose-800">
                                            <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                                            <span>Expired {{ $inspDate->format('M d, Y') }}</span>
                                        </span>
                                    @elseif($inspSoon)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                                            <i class="fa-solid fa-clock text-[10px]"></i>
                                            <span>Due {{ $inspDate->format('M d, Y') }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold text-xs">
                                            <i class="fa-solid fa-shield-check text-emerald-500"></i>
                                            <span>{{ $inspDate->format('M d, Y') }}</span>
                                        </span>
                                    @endif

                                    @if($truck->registration_expiration_date)
                                        <div class="text-[10px] text-slate-400 mt-0.5 font-mono">
                                            Reg: {{ $truck->registration_expiration_date->format('M d, Y') }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <div class="inline-flex items-center gap-1">
                                        <button 
                                            type="button" 
                                            @click="openInspector({
                                                kind: 'Power Unit / Tractor',
                                                unit_number: '{{ $truck->unit_number }}',
                                                vin: '{{ $truck->vin }}',
                                                specs: '{{ $truck->year }} {{ addslashes($truck->make) }} {{ addslashes($truck->model) }}',
                                                type: '{{ str_replace('_', ' ', $truck->truck_type) }}',
                                                plate: '{{ $truck->license_plate ? $truck->license_plate . ' (' . $truck->license_plate_state . ')' : 'N/A' }}',
                                                status: '{{ str_replace('_', ' ', $truck->status) }}',
                                                extra_label: 'Odometer / Fuel',
                                                extra_value: '{{ number_format($truck->current_odometer) }} mi • {{ strtoupper($truck->fuel_type) }}',
                                                driver: '{{ addslashes($truck->assignedDriver->full_name ?? 'Unassigned') }}',
                                                inspection: '{{ $inspDate ? $inspDate->format('M d, Y') : 'Missing' }}',
                                                registration: '{{ $truck->registration_expiration_date ? $truck->registration_expiration_date->format('M d, Y') : 'Missing' }}',
                                                show_url: '{{ route('fleet.trucks.show', $truck) }}',
                                                edit_url: '{{ route('fleet.trucks.edit', $truck) }}'
                                            })" 
                                            title="Quick Spec Inspector"
                                            class="rounded-lg bg-slate-100 hover:bg-[#101C2C] hover:text-white text-slate-700 p-2 text-xs transition"
                                        >
                                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                                        </button>

                                        <a href="{{ route('fleet.trucks.show', $truck) }}" title="View Unit Profile" class="rounded-lg bg-slate-100 hover:bg-indigo-600 hover:text-white text-slate-700 p-2 text-xs transition">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>

                                        @canPermission('fleet.truck.edit')
                                            <a href="{{ route('fleet.trucks.edit', $truck) }}" title="Edit Truck" class="rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 p-2 text-xs transition">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                        @endcanPermission
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center text-slate-400">
                                    <div class="max-w-sm mx-auto space-y-3">
                                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mx-auto">
                                            <i class="fa-solid fa-truck-front text-2xl"></i>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-900">No power units found</h3>
                                        <p class="text-xs text-slate-500">No tractors match your current filter criteria or none have been registered yet.</p>
                                        @canPermission('fleet.truck.create')
                                            <div class="pt-2">
                                                <a href="{{ route('fleet.trucks.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] text-white px-4 py-2 text-xs font-bold shadow-md transition">
                                                    <i class="fa-solid fa-plus"></i>
                                                    <span>Register First Truck</span>
                                                </a>
                                            </div>
                                        @endcanPermission
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($trucks->hasPages())
                <div class="border-t border-slate-100 p-4 bg-slate-50/50">
                    {{ $trucks->links() }}
                </div>
            @endif
        </div>

        <!-- Trailers Table Tab -->
        <div x-show="tab === 'trailers'" class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden" x-cloak>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/80 font-bold text-slate-600 uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="px-5 py-4">Trailer # / VIN</th>
                            <th class="px-5 py-4">Specs &amp; Dimensions</th>
                            <th class="px-5 py-4">Liftgate</th>
                            <th class="px-5 py-4">Status</th>
                            <th class="px-5 py-4">DOT &amp; Reg Compliance</th>
                            <th class="px-5 py-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($trailers as $trailer)
                            @php
                                $trlStatusConfig = match($trailer->status) {
                                    'available' => ['bg' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'icon' => 'fa-solid fa-circle-check'],
                                    'assigned', 'in_service' => ['bg' => 'bg-blue-50 text-blue-800 border-blue-200', 'icon' => 'fa-solid fa-route'],
                                    'in_maintenance' => ['bg' => 'bg-amber-50 text-amber-800 border-amber-200', 'icon' => 'fa-solid fa-wrench'],
                                    'out_of_service' => ['bg' => 'bg-rose-100 text-rose-800 border-rose-300 animate-pulse', 'icon' => 'fa-solid fa-ban'],
                                    default => ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => 'fa-solid fa-circle']
                                };

                                $trlInspDate = $trailer->annual_inspection_expiration_date;
                                $trlExpired = $trlInspDate && $trlInspDate->isPast();
                                $trlSoon = $trlInspDate && !$trlExpired && $trlInspDate->diffInDays(now()) <= 30;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition group">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('fleet.trailers.show', $trailer) }}" class="font-mono font-black text-sm text-[#101C2C] hover:text-[#F28C28] transition">
                                            #{{ $trailer->unit_number }}
                                        </a>
                                        <button type="button" @click="copyText('{{ $trailer->unit_number }}')" title="Copy Trailer #" class="text-slate-400 hover:text-slate-700 opacity-0 group-hover:opacity-100 transition">
                                            <i class="fa-regular fa-copy text-[11px]"></i>
                                        </button>
                                    </div>
                                    @if($trailer->vin)
                                        <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                            VIN: {{ $trailer->vin }}
                                        </div>
                                    @endif
                                    @if($isSuperAdmin && $trailer->organization)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                <i class="fa-solid fa-building text-[9px] text-slate-400"></i>
                                                {{ Str::limit($trailer->organization->name, 16) }}
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900">
                                        {{ $trailer->year }} {{ $trailer->make }} {{ $trailer->model }}
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                        <span class="capitalize rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-700">
                                            {{ str_replace('_', ' ', $trailer->trailer_type) }}
                                        </span>
                                        <span class="font-mono font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded">
                                            {{ $trailer->length_feet }}'
                                        </span>
                                        @if($trailer->license_plate)
                                            <span class="font-mono text-slate-400">
                                                &bull; {{ $trailer->license_plate }} ({{ $trailer->license_plate_state }})
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    @if($trailer->has_liftgate)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-bold text-indigo-700">
                                            <i class="fa-solid fa-check text-[10px]"></i>
                                            <span>Liftgate</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400 text-xs">Standard</span>
                                    @endif
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-bold capitalize {{ $trlStatusConfig['bg'] }}">
                                        <i class="{{ $trlStatusConfig['icon'] }} text-[10px]"></i>
                                        <span>{{ str_replace('_', ' ', $trailer->status) }}</span>
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    @if(!$trlInspDate)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-rose-50 border border-rose-200 px-2 py-0.5 text-[11px] font-bold text-rose-700">
                                            <i class="fa-solid fa-circle-xmark text-[10px]"></i>
                                            <span>Inspection Missing</span>
                                        </span>
                                    @elseif($trlExpired)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-rose-100 border border-rose-300 px-2 py-0.5 text-[11px] font-bold text-rose-800">
                                            <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                                            <span>Expired {{ $trlInspDate->format('M d, Y') }}</span>
                                        </span>
                                    @elseif($trlSoon)
                                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                                            <i class="fa-solid fa-clock text-[10px]"></i>
                                            <span>Due {{ $trlInspDate->format('M d, Y') }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-emerald-700 font-semibold text-xs">
                                            <i class="fa-solid fa-shield-check text-emerald-500"></i>
                                            <span>{{ $trlInspDate->format('M d, Y') }}</span>
                                        </span>
                                    @endif

                                    @if($trailer->registration_expiration_date)
                                        <div class="text-[10px] text-slate-400 mt-0.5 font-mono">
                                            Reg: {{ $trailer->registration_expiration_date->format('M d, Y') }}
                                        </div>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <div class="inline-flex items-center gap-1">
                                        <button 
                                            type="button" 
                                            @click="openInspector({
                                                kind: 'Trailer / Chassis',
                                                unit_number: '{{ $trailer->unit_number }}',
                                                vin: '{{ $trailer->vin ?? 'N/A' }}',
                                                specs: '{{ $trailer->year }} {{ addslashes($trailer->make) }} {{ addslashes($trailer->model) }}',
                                                type: '{{ str_replace('_', ' ', $trailer->trailer_type) }} ({{ $trailer->length_feet }} ft)',
                                                plate: '{{ $trailer->license_plate ? $trailer->license_plate . ' (' . $trailer->license_plate_state . ')' : 'N/A' }}',
                                                status: '{{ str_replace('_', ' ', $trailer->status) }}',
                                                extra_label: 'Liftgate Equipped',
                                                extra_value: '{{ $trailer->has_liftgate ? 'Yes (Hydraulic Liftgate)' : 'No (Standard Dock Height)' }}',
                                                driver: 'Pool Asset',
                                                inspection: '{{ $trlInspDate ? $trlInspDate->format('M d, Y') : 'Missing' }}',
                                                registration: '{{ $trailer->registration_expiration_date ? $trailer->registration_expiration_date->format('M d, Y') : 'Missing' }}',
                                                show_url: '{{ route('fleet.trailers.show', $trailer) }}',
                                                edit_url: '{{ route('fleet.trailers.edit', $trailer) }}'
                                            })" 
                                            title="Quick Spec Inspector"
                                            class="rounded-lg bg-slate-100 hover:bg-[#101C2C] hover:text-white text-slate-700 p-2 text-xs transition"
                                        >
                                            <i class="fa-solid fa-magnifying-glass-plus"></i>
                                        </button>

                                        <a href="{{ route('fleet.trailers.show', $trailer) }}" title="View Trailer Profile" class="rounded-lg bg-slate-100 hover:bg-indigo-600 hover:text-white text-slate-700 p-2 text-xs transition">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>

                                        @canPermission('fleet.trailer.edit')
                                            <a href="{{ route('fleet.trailers.edit', $trailer) }}" title="Edit Trailer" class="rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 p-2 text-xs transition">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                        @endcanPermission
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-16 text-center text-slate-400">
                                    <div class="max-w-sm mx-auto space-y-3">
                                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mx-auto">
                                            <i class="fa-solid fa-trailer text-2xl"></i>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-900">No trailers found</h3>
                                        <p class="text-xs text-slate-500">No trailers match your current filter criteria or none have been registered yet.</p>
                                        @canPermission('fleet.trailer.create')
                                            <div class="pt-2">
                                                <a href="{{ route('fleet.trailers.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] text-white px-4 py-2 text-xs font-bold shadow-md transition">
                                                    <i class="fa-solid fa-plus"></i>
                                                    <span>Register First Trailer</span>
                                                </a>
                                            </div>
                                        @endcanPermission
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($trailers->hasPages())
                <div class="border-t border-slate-100 p-4 bg-slate-50/50">
                    {{ $trailers->links() }}
                </div>
            @endif
        </div>

        <!-- Quick Asset Spec Inspector Modal -->
        <div x-show="inspectModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm" x-cloak>
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden" @click.away="inspectModal = false">
                <div class="bg-[#101C2C] p-5 text-white flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F28C28] text-white font-bold text-sm">
                            <i class="fa-solid fa-truck"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold" x-text="inspectedAsset ? 'Unit #' + inspectedAsset.unit_number : ''"></h3>
                            <p class="text-xs text-slate-300" x-text="inspectedAsset ? inspectedAsset.kind : ''"></p>
                        </div>
                    </div>
                    <button type="button" @click="inspectModal = false" class="text-slate-400 hover:text-white text-lg font-bold">
                        &times;
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs" x-if="inspectedAsset">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Vehicle Make / Model</span>
                            <span class="font-bold text-slate-900" x-text="inspectedAsset.specs"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Operational Status</span>
                            <span class="font-bold text-indigo-700 capitalize" x-text="inspectedAsset.status"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">VIN / Serial</span>
                            <span class="font-mono font-bold text-slate-800" x-text="inspectedAsset.vin"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">License Plate</span>
                            <span class="font-mono font-bold text-slate-800" x-text="inspectedAsset.plate"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block" x-text="inspectedAsset.extra_label"></span>
                            <span class="font-bold text-slate-900" x-text="inspectedAsset.extra_value"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Driver Assignment</span>
                            <span class="font-bold text-slate-900" x-text="inspectedAsset.driver"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Annual DOT Inspection</span>
                            <span class="font-bold text-slate-900" x-text="inspectedAsset.inspection"></span>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <span class="text-[10px] uppercase font-bold text-slate-400 block">Registration Expiration</span>
                            <span class="font-bold text-slate-900" x-text="inspectedAsset.registration"></span>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <a :href="inspectedAsset.edit_url" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            Edit Unit
                        </a>
                        <a :href="inspectedAsset.show_url" class="rounded-xl bg-[#101C2C] hover:bg-slate-800 px-5 py-2 text-xs font-bold text-white shadow-md transition">
                            Open Full Unit File &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Copy Toast -->
        <div 
            x-show="copyToast" 
            x-transition 
            class="fixed bottom-6 right-6 z-50 rounded-xl bg-slate-900 text-white px-4 py-2.5 text-xs font-bold shadow-2xl flex items-center gap-2"
            x-cloak
        >
            <i class="fa-solid fa-check text-emerald-400"></i>
            <span>Unit number copied to clipboard!</span>
        </div>
    </div>
</x-app-layout>