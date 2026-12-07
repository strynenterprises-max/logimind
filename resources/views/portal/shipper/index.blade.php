<x-portal-layout title="Shipper Portal (SCR-110) - LogiMind TMS">
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Shipper Visibility Portal (SCR-110)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Real-time load tracking, delivery milestones, and proof-of-delivery documents for <strong>{{ $customer->name ?? 'Your Account' }}</strong>.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('portal.shipper.invoices') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    View Billing &amp; Invoices &rarr;
                </a>
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Active Shipments</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-indigo-600">{{ $metrics['active_shipments'] }}</dd>
                <div class="mt-1 text-xs text-slate-400">In transit or staged for delivery</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Delivered Today</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['delivered_today'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Completed delivery runs</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Open Invoices</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['open_invoices_count'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Statements pending payment</div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('portal.shipper.loads') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Load # or PO/Reference #..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->has('search'))
                        <a href="{{ route('portal.shipper.loads') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Shipments Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Shipment Load #</th>
                            <th class="px-6 py-4">Your Ref / PO #</th>
                            <th class="px-6 py-4">Status Milestone</th>
                            <th class="px-6 py-4">Origin &rarr; Destination</th>
                            <th class="px-6 py-4">Proof of Delivery</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($loads as $load)
                            @php
                                $origin = $load->pickupStop();
                                $dest = $load->deliveryStop();
                                $podDoc = $load->documents->where('category', 'proof_of_delivery')->first();
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    <a href="{{ route('portal.shipper.loads.show', $load) }}" class="text-indigo-600 hover:underline">
                                        {{ $load->load_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-700">
                                    {{ $load->reference_number ?? 'None' }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize bg-slate-100 text-slate-800">
                                        {{ str_replace('_', ' ', $load->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-700">
                                    <div>{{ $origin ? "{$origin->city}, {$origin->state}" : 'Origin' }}</div>
                                    <div class="text-slate-400">&rarr; {{ $dest ? "{$dest->city}, {$dest->state}" : 'Destination' }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    @if($podDoc)
                                        <a href="{{ route('portal.shipper.documents.download', $podDoc) }}" class="text-indigo-600 font-semibold hover:underline inline-flex items-center gap-1">
                                            &check; Download Signed POD
                                        </a>
                                    @elseif($load->is_pod_verified)
                                        <span class="text-emerald-700 font-semibold">&check; Verified on File</span>
                                    @else
                                        <span class="text-slate-400">In Transit</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('portal.shipper.loads.show', $load) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">
                                        Track Shipment &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    No freight shipments found for your account.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($loads->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $loads->links() }}
                </div>
            @endif
        </div>
    </div>
</x-portal-layout>
