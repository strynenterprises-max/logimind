<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Work Order Management (SCR-081)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Track shop repairs, preventative maintenance, parts/labor expenses, and unit return-to-service status (BR-014).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
                <a href="{{ route('maintenance.schedules.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition flex items-center gap-1.5">
                    PM Schedules (SCR-080)
                </a>
                <a href="{{ route('safety.dvir.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition flex items-center gap-1.5">
                    DVIR Defect Logs
                </a>
                <a href="{{ route('maintenance.work_orders.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + New Work Order (MNT-01)
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Active Work Orders</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_open'] }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">In shop or waiting for parts</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Critical Priority (Out of Service)</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-rose-600">{{ $metrics['critical_priority'] }}</dd>
                <div class="mt-1 text-xs text-rose-600 font-medium">Locks vehicle from dispatch (BR-014)</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Completed This Month</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['completed_month'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Returned to available service</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Maintenance Cost YTD</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">${{ number_format($metrics['total_cost_ytd'], 2) }}</dd>
                <div class="mt-1 text-xs text-slate-400">Parts + labor expenses</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('maintenance.work_orders.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by WO #, Truck #, Description..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="waiting_for_parts" {{ request('status') === 'waiting_for_parts' ? 'selected' : '' }}>Waiting for Parts</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->hasAny(['search', 'status', 'priority']))
                        <a href="{{ route('maintenance.work_orders.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Work Orders Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Work Order #</th>
                            <th class="px-6 py-4">Unit #</th>
                            <th class="px-6 py-4">Priority</th>
                            <th class="px-6 py-4">Maintenance Type</th>
                            <th class="px-6 py-4">Description</th>
                            <th class="px-6 py-4">Total Cost</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($workOrders as $wo)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="{{ route('maintenance.work_orders.show', $wo) }}" class="text-indigo-600 hover:underline">
                                        {{ $wo->work_order_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    @if($wo->truck)
                                        Truck #{{ $wo->truck->unit_number }}
                                    @elseif($wo->trailer)
                                        Trailer #{{ $wo->trailer->unit_number }}
                                    @else
                                        Shop / Misc
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $prioClass = match($wo->priority) {
                                            'critical' => 'bg-rose-100 text-rose-800 border-rose-200',
                                            'high' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase border {{ $prioClass }}">
                                        {{ $wo->priority }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 capitalize text-xs text-slate-700 font-medium">
                                    {{ $wo->maintenance_type }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600 max-w-xs truncate">
                                    {{ $wo->description }}
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    ${{ number_format($wo->total_cost, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $woStatusClass = match($wo->status) {
                                            'completed' => 'bg-emerald-100 text-emerald-800',
                                            'in_progress' => 'bg-blue-100 text-blue-800',
                                            'waiting_for_parts' => 'bg-amber-100 text-amber-800',
                                            'cancelled' => 'bg-slate-200 text-slate-600 line-through',
                                            default => 'bg-slate-100 text-slate-800'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $woStatusClass }}">
                                        {{ str_replace('_', ' ', $wo->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('maintenance.work_orders.show', $wo) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">View</a>
                                    @if(!$wo->isCompleted())
                                        <a href="{{ route('maintenance.work_orders.edit', $wo) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Edit</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No maintenance work orders found matching filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($workOrders->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $workOrders->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
