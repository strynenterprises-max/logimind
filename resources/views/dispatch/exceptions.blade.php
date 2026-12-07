<x-app-layout>
    <div class="space-y-6" x-data="{ logModal: false, resolveModal: false, activeException: null }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('dispatch.board') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Dispatch Board</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Dispatch Exception &amp; Delay Log (SCR-053)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Track en-route disruptions, weather delays, mechanical breakdowns, and traffic delays with audited resolution workflows.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <button type="button" @click="logModal = true" class="rounded-xl bg-rose-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-rose-500 transition">
                    + Log New Exception (EXC-01)
                </button>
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
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Open Exceptions</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['open_total'] }}</dd>
                <div class="mt-1 text-xs text-rose-600 font-medium">Awaiting Dispatcher Action</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Critical Severity</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-rose-600">{{ $metrics['critical'] }}</dd>
                <div class="mt-1 text-xs text-rose-600 font-medium">Breakdown / Accidents</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">High Severity</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['high'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Major ETA Delays</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Resolved Today</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['resolved_today'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Successfully Restored</div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('dispatch.exceptions.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
                        <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                    </select>
                </div>
                <div>
                    <select name="severity" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Severities</option>
                        <option value="critical" {{ request('severity') === 'critical' ? 'selected' : '' }}>Critical</option>
                        <option value="high" {{ request('severity') === 'high' ? 'selected' : '' }}>High</option>
                        <option value="medium" {{ request('severity') === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="low" {{ request('severity') === 'low' ? 'selected' : '' }}>Low</option>
                    </select>
                </div>
                <div>
                    <select name="exception_type" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Exception Types</option>
                        <option value="delay" {{ request('exception_type') === 'delay' ? 'selected' : '' }}>ETA Delay</option>
                        <option value="breakdown" {{ request('exception_type') === 'breakdown' ? 'selected' : '' }}>Breakdown</option>
                        <option value="weather" {{ request('exception_type') === 'weather' ? 'selected' : '' }}>Severe Weather</option>
                        <option value="traffic" {{ request('exception_type') === 'traffic' ? 'selected' : '' }}>Traffic Congestion</option>
                        <option value="accident" {{ request('exception_type') === 'accident' ? 'selected' : '' }}>Accident / Collision</option>
                        <option value="missed_appointment" {{ request('exception_type') === 'missed_appointment' ? 'selected' : '' }}>Missed Appointment</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->hasAny(['status', 'severity', 'exception_type']))
                        <a href="{{ route('dispatch.exceptions.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Exceptions Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Load #</th>
                            <th class="px-6 py-4">Type</th>
                            <th class="px-6 py-4">Severity</th>
                            <th class="px-6 py-4">Description</th>
                            <th class="px-6 py-4">Est. Delay</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Reported</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($exceptions as $exc)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="{{ route('loads.show', $exc->load) }}" class="text-indigo-600 hover:underline">
                                        {{ $exc->load->load_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 capitalize font-semibold text-xs text-slate-800">
                                    {{ str_replace('_', ' ', $exc->exception_type) }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $sevClass = match($exc->severity) {
                                            'critical' => 'bg-rose-100 text-rose-800 border-rose-200',
                                            'high' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase border {{ $sevClass }}">
                                        {{ $exc->severity }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-700 max-w-xs truncate">
                                    {{ $exc->description }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-900">
                                    {{ $exc->estimated_delay_minutes ? "+{$exc->estimated_delay_minutes} min" : '-' }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $exc->status === 'resolved' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $exc->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-400">
                                    {{ $exc->created_at->diffForHumans() }}
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    @if($exc->isOpen())
                                        <button type="button" @click="activeException = {{ json_encode($exc) }}; resolveModal = true" class="rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-500 shadow-sm">
                                            Resolve
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400 italic">Resolved</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No transit exceptions logged matching filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($exceptions->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $exceptions->links() }}
                </div>
            @endif
        </div>

        <!-- Log Exception Modal -->
        <div x-show="logModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Log Transit Exception (EXC-01)</h3>
                <form action="{{ route('dispatch.exceptions.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Target Load *</label>
                        <select name="load_id" required class="w-full rounded-xl border-slate-300 text-xs shadow-sm">
                            <option value="">Select Load...</option>
                            @foreach(\App\Models\Load::whereNotIn('status', ['paid', 'cancelled'])->latest()->take(30)->get() as $ld)
                                <option value="{{ $ld->id }}">{{ $ld->load_number }} ({{ $ld->customer->name ?? '' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Type *</label>
                            <select name="exception_type" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="delay">ETA Delay</option>
                                <option value="breakdown">Breakdown</option>
                                <option value="weather">Severe Weather</option>
                                <option value="traffic">Traffic Congestion</option>
                                <option value="accident">Accident</option>
                                <option value="missed_appointment">Missed Appt</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Severity *</label>
                            <select name="severity" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="critical">Critical</option>
                                <option value="high" selected>High</option>
                                <option value="medium">Medium</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Estimated Delay (Minutes)</label>
                        <input type="number" name="estimated_delay_minutes" value="60" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Description / Notes *</label>
                        <textarea name="description" rows="3" required placeholder="Describe issue and driver status..." class="w-full rounded-xl border-slate-300 text-xs"></textarea>
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="update_load_status" value="1" checked class="rounded border-slate-300 text-rose-600">
                            <span class="text-xs font-semibold text-rose-800">Move load state machine to Exception (BR-004)</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="logModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-rose-500">Log Exception</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Resolve Exception Modal -->
        <div x-show="resolveModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Resolve Transit Exception</h3>
                <form :action="`/dispatch/exceptions/${activeException?.id}/resolve`" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Resolution Action Taken *</label>
                        <textarea name="action_taken" rows="3" required placeholder="e.g. Mobile repair unit completed tire replacement, driver en route" class="w-full rounded-xl border-slate-300 text-xs"></textarea>
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="restore_load_status" value="1" checked class="rounded border-slate-300 text-emerald-600">
                            <span class="text-xs font-semibold text-emerald-800">Restore load status back to active (In Transit)</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="resolveModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500">Confirm Resolution</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
