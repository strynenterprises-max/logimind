<x-app-layout>
    <div class="space-y-6" x-data="{ createModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('maintenance.work_orders.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Work Orders</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Fleet Maintenance Schedules &amp; Service Due Alerts (SCR-080)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Track preventative maintenance by mileage intervals and calendar days. Overdue maintenance locks truck from dispatch (BR-014).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
                <form action="{{ route('maintenance.schedules.scan') }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        &circlearrowright; Run Overdue Mileage Scan (BR-014)
                    </button>
                </form>
                <button type="button" @click="createModal = true" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Add Maintenance Schedule
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Active PM Schedules</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_schedules'] }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">Interval rules tracking fleet assets</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Overdue Service Alerts (BR-014)</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-rose-600">{{ $metrics['overdue_count'] }}</dd>
                <div class="mt-1 text-xs text-rose-600 font-medium">Assets locked or due for service</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Due This Calendar Month</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['due_this_month'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Upcoming scheduled maintenance</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('maintenance.schedules.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ !request('overdue_only') ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    All Schedules
                </a>
                <a href="{{ route('maintenance.schedules.index', ['overdue_only' => 1]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ request('overdue_only') ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                    Overdue Only ({{ $metrics['overdue_count'] }})
                </a>
            </div>
            <a href="{{ route('maintenance.work_orders.create') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                Open Work Order for Service &rarr;
            </a>
        </div>

        <!-- Schedules Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Vehicle Unit</th>
                            <th class="px-6 py-4">Service Task</th>
                            <th class="px-6 py-4">Interval (Miles / Days)</th>
                            <th class="px-6 py-4">Last Performed</th>
                            <th class="px-6 py-4">Next Due Odometer</th>
                            <th class="px-6 py-4">Next Due Date</th>
                            <th class="px-6 py-4">Status / Alert</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($schedules as $sched)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    @if($sched->truck)
                                        <span class="text-indigo-600">Truck #{{ $sched->truck->unit_number }}</span>
                                        <div class="text-[11px] text-slate-400 font-normal">Odo: {{ number_format($sched->truck->current_odometer) }} mi</div>
                                    @elseif($sched->trailer)
                                        <span class="text-slate-700">Trailer #{{ $sched->trailer->unit_number }}</span>
                                    @else
                                        <span class="text-slate-400">All Fleet</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-semibold text-slate-900">
                                    {{ $sched->service_name }}
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-700">
                                    {{ $sched->interval_miles ? number_format($sched->interval_miles).' mi' : '-' }}
                                    @if($sched->interval_days)
                                        / {{ $sched->interval_days }} days
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600 space-y-0.5">
                                    <div>{{ $sched->last_service_date ? $sched->last_service_date->format('M d, Y') : 'Never' }}</div>
                                    @if($sched->last_service_odometer)
                                        <div class="font-mono text-slate-400">@ {{ number_format($sched->last_service_odometer) }} mi</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-900">
                                    {{ $sched->next_service_odometer ? number_format($sched->next_service_odometer).' mi' : '-' }}
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold">
                                    {{ $sched->next_service_date ? $sched->next_service_date->format('M d, Y') : '-' }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($sched->is_overdue)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-800 animate-pulse">
                                            &excl; OVERDUE (BR-014)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                            &check; On Schedule
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('maintenance.work_orders.create') }}?truck_id={{ $sched->truck_id }}&description=PM Service: {{ urlencode($sched->service_name) }}" class="rounded bg-indigo-50 border border-indigo-200 px-2.5 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                        Open Work Order
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No preventative maintenance schedules configured yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($schedules->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $schedules->links() }}
                </div>
            @endif
        </div>

        <!-- Add Schedule Modal -->
        <div x-show="createModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="createModal = false">
                <h3 class="text-base font-bold text-slate-900">Add Preventative Maintenance Schedule</h3>
                <form action="{{ route('maintenance.schedules.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Service Name / PM Code *</label>
                        <input type="text" name="service_name" required placeholder="e.g. Engine Oil &amp; Filter Change (PM-A)" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Target Tractor</label>
                            <select name="truck_id" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="">None (or Trailer)</option>
                                @foreach($trucks as $trk)
                                    <option value="{{ $trk->id }}">Unit #{{ $trk->unit_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Target Trailer</label>
                            <select name="trailer_id" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="">None</option>
                                @foreach($trailers as $tlr)
                                    <option value="{{ $tlr->id }}">Trailer #{{ $tlr->unit_number }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Interval (Miles)</label>
                            <input type="number" name="interval_miles" placeholder="25000" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Interval (Days)</label>
                            <input type="number" name="interval_days" placeholder="90" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Last Service Date</label>
                            <input type="date" name="last_service_date" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Last Service Odometer</label>
                            <input type="number" name="last_service_odometer" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="createModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Save Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
