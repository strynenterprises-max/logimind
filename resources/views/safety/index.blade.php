<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Safety &amp; Compliance Command Center (SCR-082)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    DOT compliance, safety incident tracking, DVIR inspection defects, and drug &amp; alcohol testing.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
                <a href="{{ route('safety.dvir.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition flex items-center gap-1.5">
                    DVIR Defect Logs (INS-01)
                </a>
                <a href="{{ route('safety.drug_tests.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition flex items-center gap-1.5">
                    Drug &amp; Alcohol Register
                </a>
                <a href="{{ route('safety.incidents.create') }}" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-rose-500 transition">
                    + Report Safety Incident (SAF-01)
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
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Safety Incidents</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_incidents'] }}</dd>
                <div class="mt-1 text-xs text-slate-500">Recorded fleet occurrences</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Open Investigations</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-rose-600">{{ $metrics['open_investigations'] }}</dd>
                <div class="mt-1 text-xs text-rose-600 font-medium">Pending safety root-cause review</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">DOT Recordable Collisions</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['dot_recordable'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Reportable to FMCSA register</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Est. Damage &amp; Claims</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">${{ number_format($metrics['total_claims'], 2) }}</dd>
                <div class="mt-1 text-xs text-slate-400">Claims / repair estimates</div>
            </div>
        </div>

        <!-- Incidents Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Safety Incident Registry</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Incident #</th>
                            <th class="px-6 py-4">Type</th>
                            <th class="px-6 py-4">Severity</th>
                            <th class="px-6 py-4">Driver &amp; Truck</th>
                            <th class="px-6 py-4">Location</th>
                            <th class="px-6 py-4">Date</th>
                            <th class="px-6 py-4">DOT Recordable</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($incidents as $inc)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="{{ route('safety.incidents.show', $inc) }}" class="text-indigo-600 hover:underline">
                                        {{ $inc->incident_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 capitalize font-semibold text-xs text-slate-800">
                                    {{ str_replace('_', ' ', $inc->incident_type) }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $sevClass = match($inc->severity) {
                                            'critical_dot_recordable' => 'bg-rose-100 text-rose-800 border-rose-200',
                                            'high' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase border {{ $sevClass }}">
                                        {{ str_replace('_', ' ', $inc->severity) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    <div class="font-medium text-slate-900">{{ $inc->driver->full_name ?? 'No Driver' }}</div>
                                    <div class="text-slate-400 font-mono">{{ $inc->truck ? "Unit #{$inc->truck->unit_number}" : 'No Unit' }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-700 max-w-xs truncate">
                                    {{ $inc->location }}, {{ $inc->city }} {{ $inc->state }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">
                                    {{ $inc->incident_date->format('M d, Y H:i') }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($inc->is_dot_recordable)
                                        <span class="text-xs font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">YES</span>
                                    @else
                                        <span class="text-xs text-slate-400">No</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $inc->status === 'closed' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ str_replace('_', ' ', $inc->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('safety.incidents.show', $inc) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                    No safety incidents recorded in registry.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($incidents->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $incidents->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
