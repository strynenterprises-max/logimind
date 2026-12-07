<x-portal-layout title="Broker Freight Board - Partner Portal">
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Broker &amp; Carrier Partner Freight Board</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Track freight shipments, delivery milestones, and retrieve signed Proof of Delivery documents.
                </p>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('portal.broker.loads') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Load # or Reference #..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->has('search'))
                        <a href="{{ route('portal.broker.loads') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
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
                            <th class="px-6 py-4">Load #</th>
                            <th class="px-6 py-4">Ref #</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Routing</th>
                            <th class="px-6 py-4">POD Document</th>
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
                                    {{ $load->load_number }}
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
                                    {{ $origin ? "{$origin->city}, {$origin->state}" : 'Origin' }} &rarr; {{ $dest ? "{$dest->city}, {$dest->state}" : 'Destination' }}
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    @if($podDoc)
                                        <a href="{{ route('portal.broker.documents.download', $podDoc) }}" class="text-indigo-600 font-semibold hover:underline inline-flex items-center gap-1">
                                            &check; Download Signed POD
                                        </a>
                                    @else
                                        <span class="text-slate-400">Not available</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <span class="text-xs text-slate-400">Active</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    No shipments available on broker board.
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
