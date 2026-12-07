<x-app-layout>
    <div class="space-y-6" x-data="{
        previewModal: false,
        statusModal: false,
        selectedLoad: null,
        targetStatus: '',
        statusReason: '',
        copyTooltip: false,

        openPreview(load) {
            this.selectedLoad = load;
            this.previewModal = true;
        },
        openStatusModal(load) {
            this.selectedLoad = load;
            this.targetStatus = '';
            this.statusReason = '';
            this.statusModal = true;
        },
        copyToClipboard(text) {
            navigator.clipboard.writeText(text);
            this.copyTooltip = true;
            setTimeout(() => { this.copyTooltip = false; }, 2000);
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
                        <span>Dispatch & Freight Operations</span>
                        <span class="text-slate-600">/</span>
                        <span class="text-slate-200">Interactive Load Board</span>
                        <span class="ml-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            20-STATE LIFECYCLE DISPATCH ACTIVE
                        </span>
                    </div>

                    <h1 class="text-2xl lg:text-3xl font-black tracking-tight text-white flex items-center gap-3">
                        <i class="fa-solid fa-truck-ramp-box text-[#F28C28]"></i>
                        Enterprise Freight Load Board
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 max-w-2xl leading-relaxed">
                        End-to-end multi-stop freight dispatching, route verification, asset scheduling, real-time tracking, POD document audits, and automated invoicing pipeline.
                    </p>
                </div>

                <!-- Action Controls & Tenant Switcher -->
                <div class="flex flex-wrap items-center gap-3">
                    @if($isSuperAdmin && $organizations->count() > 0)
                        <form method="GET" action="{{ route('loads.index') }}" class="flex items-center gap-2">
                            <label for="load_org_select" class="text-xs text-slate-300 font-semibold whitespace-nowrap">Carrier Scope:</label>
                            <select id="load_org_select" name="organization_id" onchange="this.form.submit()" class="rounded-xl bg-slate-900/90 border border-slate-700 text-xs text-white px-3 py-2 focus:ring-2 focus:ring-[#F28C28] focus:border-transparent">
                                <option value="">Platform Wide (All Tenants)</option>
                                @foreach($organizations as $org)
                                    <option value="{{ $org->id }}" {{ $selectedOrgId == $org->id ? 'selected' : '' }}>
                                        {{ $org->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <a href="{{ route('dispatch.board') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition">
                        <i class="fa-solid fa-map-location-dot text-indigo-400"></i>
                        <span>Live Dispatch Board</span>
                    </a>

                    <a href="{{ route('loads.index', array_merge(request()->query(), ['export' => 'csv'])) }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 px-4 py-2.5 text-xs font-bold text-slate-200 shadow-sm transition">
                        <i class="fa-solid fa-file-csv text-emerald-400"></i>
                        <span>Export CSV</span>
                    </a>

                    @canPermission('loads.load.create')
                        <a href="{{ route('loads.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] text-white px-5 py-2.5 text-xs font-bold shadow-lg shadow-[#F28C28]/25 transition">
                            <i class="fa-solid fa-plus"></i>
                            <span>+ Build New Load</span>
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

        @if($metrics['exception_count'] > 0)
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-xs text-rose-800 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2 font-semibold">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
                    <span>Active Attention Required: <strong>{{ $metrics['exception_count'] }} freight load(s)</strong> are in Exception status!</span>
                </div>
                <a href="{{ route('loads.index', ['tab' => 'exceptions']) }}" class="rounded-lg bg-rose-600 hover:bg-rose-700 text-white px-3 py-1 text-xs font-bold transition">
                    View Exceptions &rarr;
                </a>
            </div>
        @endif

        <!-- Executive KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Active Freight Pipeline -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Active Freight Pipeline</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <i class="fa-solid fa-boxes-packing text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-slate-900">{{ $metrics['total_active'] }}</span>
                    <span class="text-xs font-medium text-slate-400">loads in progress</span>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs font-mono">
                    <span class="text-slate-500">Total Active Yield:</span>
                    <span class="font-bold text-slate-900">${{ number_format($metrics['active_revenue'], 2) }}</span>
                </div>
            </div>

            <!-- Dispatched & Rolling -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Rolling & Dispatched</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <i class="fa-solid fa-truck-fast text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-amber-600">{{ $metrics['dispatched'] }}</span>
                    <span class="text-xs font-medium text-slate-400">units en route</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-amber-700 font-medium">
                    <span class="h-2 w-2 rounded-full bg-amber-500 animate-ping"></span>
                    <span>Active wheels turning</span>
                </div>
            </div>

            <!-- POD Verification Pending -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Delivered / POD Review</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <i class="fa-solid fa-file-signature text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-sky-600">{{ $metrics['pod_pending'] }}</span>
                    <span class="text-xs font-medium text-slate-400">loads delivered</span>
                </div>
                <div class="mt-3 flex items-center gap-1.5 text-xs text-sky-700 font-medium">
                    <i class="fa-solid fa-clock text-[11px]"></i>
                    <span>Awaiting bill of lading sign-off</span>
                </div>
            </div>

            <!-- Ready to Invoice -->
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200 hover:shadow-md transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Ready to Invoice</span>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-black tracking-tight text-emerald-600">{{ $metrics['ready_to_invoice'] }}</span>
                    <span class="text-xs font-medium text-slate-400">cleared for billing</span>
                </div>
                <div class="mt-3 flex items-center justify-between text-xs font-mono">
                    <span class="text-slate-500">Billable Value:</span>
                    <span class="font-bold text-emerald-700">${{ number_format($metrics['ready_to_invoice_value'], 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Quick Status Filter Tab Ribbon -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs font-bold border-b border-slate-200">
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'all'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? 'all') === 'all' ? 'bg-[#101C2C] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                All Freight ({{ $loads->total() }})
            </a>
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'active'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? '') === 'active' ? 'bg-[#101C2C] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                Active Pipeline ({{ $metrics['total_active'] }})
            </a>
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'booked_planned'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? '') === 'booked_planned' ? 'bg-[#101C2C] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                Booked / Planned
            </a>
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'rolling'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? '') === 'rolling' ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                Rolling & In Transit ({{ $metrics['dispatched'] }})
            </a>
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'pod_pending'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? '') === 'pod_pending' ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                Delivered / POD Review ({{ $metrics['pod_pending'] }})
            </a>
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'ready_to_invoice'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? '') === 'ready_to_invoice' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                Ready to Invoice ({{ $metrics['ready_to_invoice'] }})
            </a>
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'completed'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? '') === 'completed' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                Invoiced & Paid
            </a>
            <a href="{{ route('loads.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'exceptions'])) }}" 
               class="px-4 py-2 rounded-xl transition whitespace-nowrap {{ ($tab ?? '') === 'exceptions' ? 'bg-rose-600 text-white shadow-sm' : 'text-rose-600 hover:bg-rose-50' }}">
                Exceptions ({{ $metrics['exception_count'] }})
            </a>
        </div>

        <!-- Advanced Search & Filter Toolbar -->
        <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('loads.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <input type="hidden" name="tab" value="{{ $tab ?? 'all' }}">
                @if($isSuperAdmin && $selectedOrgId)
                    <input type="hidden" name="organization_id" value="{{ $selectedOrgId }}">
                @endif

                <!-- Search Input -->
                <div class="lg:col-span-2 relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs"></i>
                    </div>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Search Load #, Ref #, Shipper, Driver, City..." 
                        class="w-full pl-9 rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]"
                    >
                </div>

                <!-- Customer Filter -->
                <div>
                    <select name="customer_id" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                        <option value="">All Shippers / Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                {{ Str::limit($c->name, 22) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Equipment Filter -->
                <div>
                    <select name="equipment_type" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                        <option value="">All Equipment</option>
                        <option value="dry_van" {{ request('equipment_type') === 'dry_van' ? 'selected' : '' }}>Dry Van (53')</option>
                        <option value="reefer" {{ request('equipment_type') === 'reefer' ? 'selected' : '' }}>Reefer / Temp Controlled</option>
                        <option value="flatbed" {{ request('equipment_type') === 'flatbed' ? 'selected' : '' }}>Flatbed</option>
                        <option value="step_deck" {{ request('equipment_type') === 'step_deck' ? 'selected' : '' }}>Step Deck</option>
                        <option value="power_only" {{ request('equipment_type') === 'power_only' ? 'selected' : '' }}>Power Only</option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <select name="status" class="w-full rounded-xl border-slate-300 text-xs shadow-sm focus:border-[#F28C28] focus:ring-[#F28C28]">
                        <option value="">All 20 Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="quoted" {{ request('status') === 'quoted' ? 'selected' : '' }}>Quoted</option>
                        <option value="booked" {{ request('status') === 'booked' ? 'selected' : '' }}>Booked</option>
                        <option value="planned" {{ request('status') === 'planned' ? 'selected' : '' }}>Planned</option>
                        <option value="assigned" {{ request('status') === 'assigned' ? 'selected' : '' }}>Assigned</option>
                        <option value="dispatched" {{ request('status') === 'dispatched' ? 'selected' : '' }}>Dispatched</option>
                        <option value="en_route_to_pickup" {{ request('status') === 'en_route_to_pickup' ? 'selected' : '' }}>En Route to Pickup</option>
                        <option value="at_pickup" {{ request('status') === 'at_pickup' ? 'selected' : '' }}>At Pickup</option>
                        <option value="loaded" {{ request('status') === 'loaded' ? 'selected' : '' }}>Loaded</option>
                        <option value="in_transit" {{ request('status') === 'in_transit' ? 'selected' : '' }}>In Transit</option>
                        <option value="at_delivery" {{ request('status') === 'at_delivery' ? 'selected' : '' }}>At Delivery</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="pod_pending" {{ request('status') === 'pod_pending' ? 'selected' : '' }}>POD Pending</option>
                        <option value="pod_received" {{ request('status') === 'pod_received' ? 'selected' : '' }}>POD Received</option>
                        <option value="pod_verified" {{ request('status') === 'pod_verified' ? 'selected' : '' }}>POD Verified</option>
                        <option value="ready_to_invoice" {{ request('status') === 'ready_to_invoice' ? 'selected' : '' }}>Ready to Invoice</option>
                        <option value="invoiced" {{ request('status') === 'invoiced' ? 'selected' : '' }}>Invoiced</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="exception" {{ request('status') === 'exception' ? 'selected' : '' }}>Exception</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                </div>

                <!-- Submit & Clear -->
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white py-2 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        <span>Apply</span>
                    </button>
                    @if(request()->hasAny(['search', 'customer_id', 'equipment_type', 'status', 'sort']))
                        <a href="{{ route('loads.index', ['tab' => $tab ?? 'all']) }}" class="rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-2 text-xs font-bold transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Premium Freight Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50/80 font-bold text-slate-600 uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="px-5 py-4">Load # / Ref</th>
                            <th class="px-5 py-4">Lifecycle State</th>
                            <th class="px-5 py-4">Shipper / Customer</th>
                            <th class="px-5 py-4">Routing (Origin &rarr; Dest)</th>
                            <th class="px-5 py-4">Assigned Assets</th>
                            <th class="px-5 py-4 text-right">Yield & Rate</th>
                            <th class="px-5 py-4 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($loads as $load)
                            @php
                                $origin = $load->pickupStop();
                                $dest = $load->deliveryStop();
                                $rpm = $load->total_miles > 0 ? round($load->total_rate / $load->total_miles, 2) : 0.00;

                                $statusConfig = [
                                    'draft' => ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => 'fa-regular fa-file-lines'],
                                    'quoted' => ['bg' => 'bg-blue-50 text-blue-700 border-blue-200', 'icon' => 'fa-solid fa-file-invoice'],
                                    'booked' => ['bg' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'icon' => 'fa-solid fa-bookmark'],
                                    'planned' => ['bg' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => 'fa-solid fa-calendar-check'],
                                    'assigned' => ['bg' => 'bg-cyan-50 text-cyan-700 border-cyan-200', 'icon' => 'fa-solid fa-user-tag'],
                                    'dispatched' => ['bg' => 'bg-amber-50 text-amber-800 border-amber-200', 'icon' => 'fa-solid fa-truck-arrow-right'],
                                    'en_route_to_pickup' => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'icon' => 'fa-solid fa-location-arrow'],
                                    'at_pickup' => ['bg' => 'bg-amber-100 text-amber-900 border-amber-300', 'icon' => 'fa-solid fa-warehouse'],
                                    'loaded' => ['bg' => 'bg-blue-50 text-blue-800 border-blue-200', 'icon' => 'fa-solid fa-dolly'],
                                    'in_transit' => ['bg' => 'bg-blue-100 text-blue-900 border-blue-300 animate-pulse', 'icon' => 'fa-solid fa-road'],
                                    'at_delivery' => ['bg' => 'bg-teal-50 text-teal-800 border-teal-200', 'icon' => 'fa-solid fa-map-pin'],
                                    'delivered' => ['bg' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'icon' => 'fa-solid fa-check-double'],
                                    'pod_pending' => ['bg' => 'bg-yellow-50 text-yellow-800 border-yellow-200', 'icon' => 'fa-solid fa-file-signature'],
                                    'pod_received' => ['bg' => 'bg-sky-50 text-sky-800 border-sky-200', 'icon' => 'fa-solid fa-file-circle-check'],
                                    'pod_verified' => ['bg' => 'bg-teal-50 text-teal-900 border-teal-200', 'icon' => 'fa-solid fa-badge-check'],
                                    'ready_to_invoice' => ['bg' => 'bg-emerald-100 text-emerald-900 border-emerald-300', 'icon' => 'fa-solid fa-receipt'],
                                    'invoiced' => ['bg' => 'bg-indigo-100 text-indigo-900 border-indigo-300', 'icon' => 'fa-solid fa-money-check-dollar'],
                                    'paid' => ['bg' => 'bg-emerald-200 text-emerald-950 border-emerald-400', 'icon' => 'fa-solid fa-circle-dollar-to-slot'],
                                    'exception' => ['bg' => 'bg-rose-100 text-rose-800 border-rose-300 animate-bounce', 'icon' => 'fa-solid fa-triangle-exclamation'],
                                    'cancelled' => ['bg' => 'bg-slate-200 text-slate-500 border-slate-300 line-through', 'icon' => 'fa-solid fa-ban'],
                                ];
                                $cfg = $statusConfig[$load->status] ?? ['bg' => 'bg-slate-100 text-slate-800 border-slate-200', 'icon' => 'fa-solid fa-circle'];
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition group">
                                <!-- Load Number & Reference -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('loads.show', $load) }}" class="font-mono font-bold text-sm text-[#101C2C] hover:text-[#F28C28] transition">
                                            {{ $load->load_number }}
                                        </a>
                                        <button 
                                            type="button" 
                                            @click="copyToClipboard('{{ $load->load_number }}')" 
                                            title="Copy Load #" 
                                            class="text-slate-400 hover:text-slate-700 transition opacity-0 group-hover:opacity-100"
                                        >
                                            <i class="fa-regular fa-copy text-[11px]"></i>
                                        </button>
                                    </div>
                                    @if($load->reference_number)
                                        <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                            Ref: {{ $load->reference_number }}
                                        </div>
                                    @endif
                                    @if($isSuperAdmin && $load->organization)
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                <i class="fa-solid fa-building text-[9px] text-slate-400"></i>
                                                {{ Str::limit($load->organization->name, 16) }}
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                <!-- Lifecycle State -->
                                <td class="px-5 py-4">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-bold capitalize shadow-xs {{ $cfg['bg'] }}">
                                        <i class="{{ $cfg['icon'] }} text-[10px]"></i>
                                        <span>{{ str_replace('_', ' ', $load->status) }}</span>
                                    </span>
                                </td>

                                <!-- Shipper / Customer -->
                                <td class="px-5 py-4">
                                    <div class="font-bold text-slate-900 text-xs">
                                        {{ $load->customer->name ?? 'Direct Freight / Broker' }}
                                    </div>
                                    @if($load->customer?->contact_phone)
                                        <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                            {{ $load->customer->contact_phone }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Routing & Milestones -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2 font-medium text-slate-800">
                                        <span class="inline-flex items-center gap-1 font-semibold text-slate-900">
                                            <i class="fa-solid fa-circle-dot text-emerald-500 text-[9px]"></i>
                                            {{ $origin ? "{$origin->city}, {$origin->state}" : 'Origin Pending' }}
                                        </span>
                                        <i class="fa-solid fa-arrow-right text-[10px] text-slate-400"></i>
                                        <span class="inline-flex items-center gap-1 font-semibold text-slate-900">
                                            <i class="fa-solid fa-location-dot text-rose-500 text-[9px]"></i>
                                            {{ $dest ? "{$dest->city}, {$dest->state}" : 'Dest Pending' }}
                                        </span>
                                    </div>
                                    <div class="mt-1 flex items-center gap-2 text-[11px] text-slate-400">
                                        <span class="font-mono font-semibold text-slate-600">{{ number_format($load->total_miles) }} mi</span>
                                        <span>&bull;</span>
                                        <span class="capitalize">{{ str_replace('_', ' ', $load->equipment_type) }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $load->stops->count() }} Stops</span>
                                    </div>
                                </td>

                                <!-- Assigned Assets -->
                                <td class="px-5 py-4">
                                    @if($load->driver)
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-200 text-slate-700 font-bold text-[10px]">
                                                {{ substr($load->driver->first_name, 0, 1) }}{{ substr($load->driver->last_name, 0, 1) }}
                                            </span>
                                            <div>
                                                <div class="font-bold text-slate-900 text-xs">{{ $load->driver->full_name }}</div>
                                                <div class="text-[10px] text-slate-400 font-mono">
                                                    TRK: <strong class="text-slate-700">{{ $load->truck->unit_number ?? 'None' }}</strong>
                                                    @if($load->trailer)
                                                        | TRL: <strong class="text-slate-700">{{ $load->trailer->unit_number }}</strong>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-bold text-amber-700">
                                            <i class="fa-solid fa-user-slash text-[10px]"></i>
                                            <span>Unassigned</span>
                                        </span>
                                    @endif
                                </td>

                                <!-- Financials & Yield -->
                                <td class="px-5 py-4 text-right">
                                    <div class="font-mono font-black text-sm text-slate-900">
                                        ${{ number_format($load->total_rate, 2) }}
                                    </div>
                                    <div class="text-[11px] font-mono text-emerald-700 font-bold mt-0.5">
                                        ${{ number_format($rpm, 2) }}/mi
                                    </div>
                                    @if($load->fuel_surcharge > 0)
                                        <div class="text-[10px] text-slate-400 font-mono">
                                            +${{ number_format($load->fuel_surcharge, 2) }} FSC
                                        </div>
                                    @endif
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4 text-center">
                                    <div class="inline-flex items-center gap-1">
                                        <a 
                                            href="{{ route('loads.show', $load) }}" 
                                            title="View Load Master File"
                                            class="rounded-lg bg-slate-100 hover:bg-[#101C2C] hover:text-white text-slate-700 p-2 text-xs transition"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </a>

                                        @canPermission('loads.load.edit')
                                            @if(!in_array($load->status, ['invoiced', 'paid']))
                                                <a 
                                                    href="{{ route('loads.edit', $load) }}" 
                                                    title="Edit Load"
                                                    class="rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 p-2 text-xs transition"
                                                >
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                            @endif
                                        @endcanPermission

                                        <button 
                                            type="button" 
                                            @click="openStatusModal({
                                                id: '{{ $load->id }}',
                                                load_number: '{{ $load->load_number }}',
                                                current_status: '{{ $load->status }}'
                                            })" 
                                            title="Advance Status"
                                            class="rounded-lg bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 p-2 text-xs transition"
                                        >
                                            <i class="fa-solid fa-arrows-spin"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center text-slate-400">
                                    <div class="max-w-sm mx-auto space-y-3">
                                        <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mx-auto">
                                            <i class="fa-solid fa-truck-moving text-2xl"></i>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-900">No freight loads found</h3>
                                        <p class="text-xs text-slate-500">
                                            No loads match your current filter parameters. Try clearing your filters or create a new load.
                                        </p>
                                        @canPermission('loads.load.create')
                                            <div class="pt-2">
                                                <a href="{{ route('loads.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#F28C28] hover:bg-[#d9771e] text-white px-4 py-2 text-xs font-bold shadow-md transition">
                                                    <i class="fa-solid fa-plus"></i>
                                                    <span>Build New Freight Load</span>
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

            @if($loads->hasPages())
                <div class="border-t border-slate-100 p-4 bg-slate-50/50">
                    {{ $loads->links() }}
                </div>
            @endif
        </div>

        <!-- Quick Status Transition Modal -->
        <div x-show="statusModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden" @click.away="statusModal = false">
                <div class="bg-[#101C2C] p-5 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white font-bold text-xs">
                            <i class="fa-solid fa-arrows-spin"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold">Advance Load Lifecycle Status</h3>
                            <p class="text-xs text-slate-300" x-text="selectedLoad ? selectedLoad.load_number : ''"></p>
                        </div>
                    </div>
                    <button type="button" @click="statusModal = false" class="text-slate-400 hover:text-white text-lg font-bold">
                        &times;
                    </button>
                </div>

                <form 
                    :action="'/loads/' + (selectedLoad ? selectedLoad.id : '') + '/status'" 
                    method="POST" 
                    class="p-6 space-y-4 text-xs"
                >
                    @csrf
                    <div>
                        <span class="text-slate-500 font-medium">Current Status:</span>
                        <span class="font-bold text-slate-900 uppercase font-mono ml-1" x-text="selectedLoad ? selectedLoad.current_status : ''"></span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Target Next Status *</label>
                        <select name="status" x-model="targetStatus" required class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]">
                            <option value="">Select Target Status...</option>
                            <option value="quoted">Quoted</option>
                            <option value="booked">Booked</option>
                            <option value="planned">Planned</option>
                            <option value="assigned">Assigned</option>
                            <option value="dispatched">Dispatched</option>
                            <option value="en_route_to_pickup">En Route to Pickup</option>
                            <option value="at_pickup">At Pickup</option>
                            <option value="loaded">Loaded</option>
                            <option value="in_transit">In Transit</option>
                            <option value="at_delivery">At Delivery</option>
                            <option value="delivered">Delivered</option>
                            <option value="pod_received">POD Received</option>
                            <option value="pod_verified">POD Verified</option>
                            <option value="ready_to_invoice">Ready to Invoice</option>
                            <option value="invoiced">Invoiced</option>
                            <option value="paid">Paid</option>
                            <option value="exception">Exception</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Transition Note / Reason</label>
                        <textarea name="reason" x-model="statusReason" rows="2" placeholder="e.g. Driver arrived at destination shipper facility on schedule." class="w-full rounded-xl border-slate-300 text-xs focus:ring-[#F28C28] focus:border-[#F28C28]"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="statusModal = false" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-xl bg-[#101C2C] hover:bg-slate-800 text-white px-5 py-2 text-xs font-bold shadow-md transition">
                            Confirm Transition
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Copy Toast Notification -->
        <div 
            x-show="copyTooltip" 
            x-transition 
            class="fixed bottom-6 right-6 z-50 rounded-xl bg-slate-900 text-white px-4 py-2.5 text-xs font-bold shadow-2xl flex items-center gap-2"
            x-cloak
        >
            <i class="fa-solid fa-check text-emerald-400"></i>
            <span>Load number copied to clipboard!</span>
        </div>
    </div>
</x-app-layout>