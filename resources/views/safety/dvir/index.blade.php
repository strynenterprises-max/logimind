<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('safety.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Safety Command Center</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Driver Vehicle Inspection Reports (DVIR Logs - INS-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    DOT pre-trip and post-trip vehicle condition inspections. Uncorrected critical defects automatically lock truck (BR-014).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('safety.dvir.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Log New DVIR Inspection (INS-01)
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
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Inspections</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_inspections'] }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">Logged pre-trip &amp; post-trip</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Satisfactory (No Defects)</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['satisfactory_total'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Cleared for highway transit</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Uncorrected Defects</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['uncorrected_defects'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Awaiting mechanic repair/signoff</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Critical Out of Service (BR-014)</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-rose-600">{{ $metrics['critical_out_of_service'] }}</dd>
                <div class="mt-1 text-xs text-rose-600 font-medium">Brakes/steering/tire locks</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('safety.dvir.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ !request('has_defects') ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    All Inspections
                </a>
                <a href="{{ route('safety.dvir.index', ['has_defects' => 1]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ request('has_defects') ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                    With Defects Only ({{ $metrics['uncorrected_defects'] }})
                </a>
            </div>
            <a href="{{ route('maintenance.work_orders.create') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                Create Work Order for Defect &rarr;
            </a>
        </div>

        <!-- Inspections Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">DVIR #</th>
                            <th class="px-6 py-4">Type</th>
                            <th class="px-6 py-4">Driver</th>
                            <th class="px-6 py-4">Tractor / Trailer</th>
                            <th class="px-6 py-4">Odometer</th>
                            <th class="px-6 py-4">Condition Status</th>
                            <th class="px-6 py-4">Inspected At</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($inspections as $insp)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="{{ route('safety.dvir.show', $insp) }}" class="text-indigo-600 hover:underline">
                                        {{ $insp->inspection_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 capitalize text-xs text-slate-700 font-semibold">
                                    {{ str_replace('_', ' ', $insp->inspection_type) }}
                                </td>
                                <td class="px-6 py-4 text-xs font-medium text-slate-900">
                                    {{ $insp->driver->full_name }}
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-800">
                                    <div>{{ $insp->truck ? "Unit #{$insp->truck->unit_number}" : 'No Truck' }}</div>
                                    <div class="text-slate-400">{{ $insp->trailer ? "Trailer #{$insp->trailer->unit_number}" : '' }}</div>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-700">
                                    {{ $insp->odometer_reading ? number_format($insp->odometer_reading).' mi' : '-' }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $condClass = match($insp->condition_status) {
                                            'satisfactory' => 'bg-emerald-100 text-emerald-800',
                                            'defects_corrected' => 'bg-blue-100 text-blue-800',
                                            'defects_uncorrected' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-slate-100 text-slate-800'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $condClass }}">
                                        {{ str_replace('_', ' ', $insp->condition_status) }}
                                    </span>
                                    @if($insp->has_critical_defects)
                                        <span class="text-[10px] font-bold text-rose-700 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200 ml-1">OOS</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-500">
                                    {{ $insp->inspected_at->format('M d, Y H:i') }}
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('safety.dvir.show', $insp) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">Inspect &rarr;</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No driver vehicle inspection reports logged matching filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($inspections->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $inspections->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
