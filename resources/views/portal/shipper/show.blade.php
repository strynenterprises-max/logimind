<x-portal-layout title="Shipment Details - Shipper Portal">
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('portal.shipper.loads') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Shipments</a>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $load->load_number }}</h1>
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold capitalize bg-slate-100 text-slate-800">
                        {{ str_replace('_', ' ', $load->status) }}
                    </span>
                    @if($load->is_pod_verified)
                        <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded border border-emerald-200">
                            &check; POD Verified
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Routing Stops Timeline & Documents -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Stops Timeline -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Shipment Stops &amp; Delivery Milestones</h2>
                    <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-3 before:bottom-3 before:w-0.5 before:bg-slate-200">
                        @foreach($load->stops as $stop)
                            <div class="relative">
                                <span class="absolute -left-6 top-1 flex h-5 w-5 items-center justify-center rounded-full {{ $stop->status === 'completed' ? 'bg-emerald-600 text-white' : ($stop->status === 'arrived' ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-700') }} text-[10px] font-bold">
                                    {{ $stop->stop_sequence }}
                                </span>

                                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded {{ $stop->stop_type === 'pickup' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                {{ $stop->stop_type }}
                                            </span>
                                            <span class="font-bold text-sm text-slate-900">{{ $stop->facility_name }}</span>
                                        </div>
                                        <span class="text-xs font-medium capitalize text-slate-500">
                                            {{ $stop->status }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600">{{ $stop->full_address }}</p>

                                    <div class="pt-2 border-t border-slate-200 text-[11px] text-slate-500 flex gap-4">
                                        <span>Actual Arrival: <strong>{{ $stop->actual_arrival_at ? $stop->actual_arrival_at->format('M d, H:i') : 'Pending' }}</strong></span>
                                        <span>Actual Departure: <strong>{{ $stop->actual_departure_at ? $stop->actual_departure_at->format('M d, H:i') : 'Pending' }}</strong></span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Verified Documents for Download -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Signed Documents &amp; Receipts</h2>
                    <div class="divide-y divide-slate-100">
                        @forelse($load->documents as $doc)
                            <div class="py-3 flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $doc->file_name }}</div>
                                    <div class="text-slate-400 capitalize">{{ str_replace('_', ' ', $doc->category) }} &bull; {{ $doc->created_at->format('M d, Y') }}</div>
                                </div>
                                <a href="{{ route('portal.shipper.documents.download', $doc) }}" class="rounded-lg bg-indigo-50 border border-indigo-200 px-3 py-1.5 font-semibold text-indigo-700 hover:bg-indigo-100">
                                    Download Document &rarr;
                                </a>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-slate-400">No documents released for this shipment yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right Col: Cargo & Customer PO Reference -->
            <div class="space-y-6">
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Shipment Details</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Your PO / Ref #:</span>
                            <span class="font-mono font-bold text-slate-900">{{ $load->reference_number ?? 'None' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Equipment Type:</span>
                            <span class="capitalize text-slate-800">{{ str_replace('_', ' ', $load->equipment_type) }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Total Route Miles:</span>
                            <span class="font-mono text-slate-800">{{ number_format($load->total_miles) }} miles</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Current Status:</span>
                            <span class="font-semibold text-indigo-600 capitalize">{{ str_replace('_', ' ', $load->status) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-portal-layout>
