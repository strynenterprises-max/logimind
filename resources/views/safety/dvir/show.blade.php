<x-app-layout>
    <div class="space-y-6" x-data="{ correctModal: false, activeDefect: null }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('safety.dvir.index') }}" class="text-indigo-600 hover:underline">&larr; DVIR Registry</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700">{{ $inspection->inspection_number }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $inspection->inspection_number }}</h1>
                    @php
                        $condClass = match($inspection->condition_status) {
                            'satisfactory' => 'bg-emerald-100 text-emerald-800',
                            'defects_corrected' => 'bg-blue-100 text-blue-800',
                            'defects_uncorrected' => 'bg-amber-100 text-amber-800',
                            default => 'bg-slate-100 text-slate-800'
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $condClass }}">
                        {{ str_replace('_', ' ', $inspection->condition_status) }}
                    </span>
                    @if($inspection->has_critical_defects)
                        <span class="text-xs font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">
                            Out of Service Condition (BR-014)
                        </span>
                    @endif
                </div>
            </div>

            <div class="mt-4 sm:mt-0 flex gap-2">
                @if($inspection->hasUncorrectedDefects())
                    <a href="{{ route('maintenance.work_orders.create') }}?truck_id={{ $inspection->truck_id }}&description=Repair defects reported on DVIR {{ $inspection->inspection_number }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                        + Open Repair Work Order
                    </a>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Defects & Mechanic Signoff -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Defects Table -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Reported Vehicle Defects</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-3">Component</th>
                                    <th class="px-4 py-3">Severity</th>
                                    <th class="px-4 py-3">Description</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($inspection->defects as $defect)
                                    <tr>
                                        <td class="px-4 py-3 font-bold uppercase text-slate-900">{{ $defect->component }}</td>
                                        <td class="px-4 py-3">
                                            @if($defect->isCritical())
                                                <span class="text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded border border-rose-200 text-[10px]">CRITICAL OOS</span>
                                            @else
                                                <span class="text-slate-600 capitalize">{{ $defect->severity }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-700 max-w-xs">{{ $defect->description }}</td>
                                        <td class="px-4 py-3">
                                            @if($defect->is_corrected)
                                                <span class="text-emerald-700 font-semibold">&check; Corrected ({{ $defect->mechanic->name ?? 'Mechanic' }})</span>
                                            @else
                                                <span class="text-amber-700 font-semibold">Uncorrected</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            @if(!$defect->is_corrected)
                                                <button type="button" @click="activeDefect = {{ json_encode($defect) }}; correctModal = true" class="rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-500 shadow-sm">
                                                    Sign Off Repair &rarr;
                                                </button>
                                            @else
                                                <span class="text-slate-400 italic">Signed Off</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-slate-500 bg-emerald-50/50">
                                            &check; No defects found. Vehicle was certified satisfactory by driver.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mechanic Certification Card -->
                @if($inspection->mechanic_signed_at)
                    <div class="rounded-2xl bg-emerald-50 p-6 shadow-sm border border-emerald-200 space-y-2 text-xs text-emerald-900">
                        <div class="flex items-center gap-2 font-bold text-sm text-emerald-800">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Mechanic Certification of Repairs (BR-014 Cleared)
                        </div>
                        <p>All safety defects have been corrected in accordance with federal motor carrier safety regulations.</p>
                        <div class="pt-2 text-emerald-800 font-mono">
                            Certified by: <strong>{{ $inspection->mechanic_signature_name }}</strong> on {{ $inspection->mechanic_signed_at->format('M d, Y H:i') }}
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Col: Inspection Metadata -->
            <div class="space-y-6">
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Inspection Summary</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Inspection Type:</span>
                            <span class="font-bold text-slate-900 capitalize">{{ str_replace('_', ' ', $inspection->inspection_type) }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Inspecting Driver:</span>
                            <span class="font-semibold text-slate-900">{{ $inspection->driver->full_name }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Tractor Unit:</span>
                            <span class="font-mono font-bold text-slate-900">{{ $inspection->truck ? "Unit #{$inspection->truck->unit_number}" : 'None' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Trailer Unit:</span>
                            <span class="font-mono font-bold text-slate-900">{{ $inspection->trailer ? "Trailer #{$inspection->trailer->unit_number}" : 'None' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Odometer:</span>
                            <span class="font-mono text-slate-900">{{ $inspection->odometer_reading ? number_format($inspection->odometer_reading).' mi' : '-' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Location:</span>
                            <span class="text-slate-800">{{ $inspection->location ?? 'Terminal' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Date Logged:</span>
                            <span class="text-slate-800">{{ $inspection->inspected_at->format('M d, Y H:i') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Defect Correction Modal -->
        <div x-show="correctModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="correctModal = false">
                <h3 class="text-base font-bold text-slate-900">Sign Off Defect Correction</h3>
                <p class="text-xs text-slate-500">
                    Signing off repair for component: <strong class="text-slate-900 uppercase" x-text="activeDefect?.component"></strong>.
                </p>

                <form :action="`/safety/dvir/defects/${activeDefect?.id}/correct`" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Mechanic Signature / Certified Name *</label>
                        <input type="text" name="mechanic_signature_name" value="{{ auth()->user()->name }}" required class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Link to Work Order (Optional)</label>
                        <select name="work_order_id" class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="">None</option>
                            @foreach($openWorkOrders as $wo)
                                <option value="{{ $wo->id }}">{{ $wo->work_order_number }} - {{ $wo->description }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="correctModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500">Certify Repair</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
