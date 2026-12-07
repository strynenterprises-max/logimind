<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('safety.index') }}" class="text-indigo-600 hover:underline">&larr; Safety Registry</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700">{{ $incident->incident_number }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $incident->incident_number }}</h1>
                    @php
                        $sevClass = match($incident->severity) {
                            'critical_dot_recordable' => 'bg-rose-100 text-rose-800 border-rose-200',
                            'high' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200'
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold uppercase border {{ $sevClass }}">
                        {{ str_replace('_', ' ', $incident->severity) }}
                    </span>
                    @if($incident->is_dot_recordable)
                        <span class="text-xs font-bold text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded border border-rose-200">
                            DOT Recordable
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Details & Investigation -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Narrative Card -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-3">
                    <h2 class="text-base font-semibold text-slate-900">Incident Narrative &amp; Facts</h2>
                    <p class="text-sm text-slate-700 font-medium whitespace-pre-line leading-relaxed">{{ $incident->description }}</p>

                    @if($incident->action_plan)
                        <div class="rounded-xl bg-amber-50 p-4 border border-amber-200 text-xs text-amber-900 space-y-1">
                            <strong class="font-semibold block text-sm">Corrective Action Plan:</strong>
                            <p class="whitespace-pre-line">{{ $incident->action_plan }}</p>
                        </div>
                    @endif
                </div>

                <!-- Update Status & Findings Form -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Safety Officer Investigation &amp; Closure</h2>
                    <form action="{{ route('safety.incidents.update', $incident) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Investigation Status *</label>
                                <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                                    <option value="open" {{ $incident->status === 'open' ? 'selected' : '' }}>Open</option>
                                    <option value="under_investigation" {{ $incident->status === 'under_investigation' ? 'selected' : '' }}>Under Investigation</option>
                                    <option value="closed" {{ $incident->status === 'closed' ? 'selected' : '' }}>Closed</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Preventability</label>
                                <select name="is_preventable" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                                    <option value="" {{ is_null($incident->is_preventable) ? 'selected' : '' }}>Under Investigation</option>
                                    <option value="1" {{ $incident->is_preventable === true ? 'selected' : '' }}>Preventable</option>
                                    <option value="0" {{ $incident->is_preventable === false ? 'selected' : '' }}>Non-Preventable</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Claim Cost Estimate ($)</label>
                                <input type="number" step="0.01" name="claim_cost_estimate" value="{{ old('claim_cost_estimate', $incident->claim_cost_estimate) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Update Action Plan / Safety Notes</label>
                            <textarea name="action_plan" rows="2" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">{{ old('action_plan', $incident->action_plan) }}</textarea>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-slate-100">
                            <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                Save Investigation Findings
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Col: Parties, Equipment & Police Report -->
            <div class="space-y-6">
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Incident Details</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Date &amp; Time:</span>
                            <span class="font-medium text-slate-900">{{ $incident->incident_date->format('M d, Y H:i') }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Location:</span>
                            <span class="text-slate-800 text-right">{{ $incident->location }}, {{ $incident->city }} {{ $incident->state }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Driver:</span>
                            <span class="font-semibold text-slate-900">{{ $incident->driver->full_name ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Tractor Unit:</span>
                            <span class="font-mono font-bold text-slate-900">{{ $incident->truck ? "Unit #{$incident->truck->unit_number}" : 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Trailer Unit:</span>
                            <span class="font-mono font-bold text-slate-900">{{ $incident->trailer ? "Trailer #{$incident->trailer->unit_number}" : 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Active Load:</span>
                            <span class="font-mono font-bold text-indigo-600">{{ $incident->load->load_number ?? 'None' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Police Report #:</span>
                            <span class="font-mono text-slate-900">{{ $incident->police_report_number ?? 'No Report' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Issuing Agency:</span>
                            <span class="text-slate-800">{{ $incident->issuing_agency ?? 'N/A' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
