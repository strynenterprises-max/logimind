<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">EDI Transaction Log &amp; Gateway (SCR-121)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Real-time X12 interchange feed. Inbound 204 tenders, outbound 214 milestones, 210 freight invoices, and 997 acknowledgments.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('edi.partners.index') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    Trading Partners (SCR-120)
                </a>
                <a href="{{ route('integrations.webhooks.index') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    Webhooks &amp; ELD
                </a>
            </div>
        </div>

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">204 Load Tenders</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-indigo-600">{{ $metrics['tenders_204'] }}</dd>
                <div class="mt-1 text-xs text-slate-400">Inbound freight offers</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">214 Status Milestones</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['status_214'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Outbound tracking pings</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">210 Invoices Sent</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['invoices_210'] }}</dd>
                <div class="mt-1 text-xs text-slate-400">Electronic freight billing</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">997 Acknowledged</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-purple-600">{{ $metrics['acks_997'] }}</dd>
                <div class="mt-1 text-xs text-purple-600 font-medium">Functional acknowledgments</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('edi.transactions.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <select name="transaction_set" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                        <option value="">All Transaction Sets</option>
                        <option value="204" {{ request('transaction_set') === '204' ? 'selected' : '' }}>204 - Motor Carrier Load Tender</option>
                        <option value="214" {{ request('transaction_set') === '214' ? 'selected' : '' }}>214 - Transportation Carrier Shipment Status</option>
                        <option value="210" {{ request('transaction_set') === '210' ? 'selected' : '' }}>210 - Freight Details &amp; Invoice</option>
                        <option value="997" {{ request('transaction_set') === '997' ? 'selected' : '' }}>997 - Functional Acknowledgment</option>
                        <option value="990" {{ request('transaction_set') === '990' ? 'selected' : '' }}>990 - Response to Load Tender</option>
                    </select>
                </div>
                <div>
                    <select name="direction" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                        <option value="">Inbound &amp; Outbound</option>
                        <option value="inbound" {{ request('direction') === 'inbound' ? 'selected' : '' }}>Inbound Only</option>
                        <option value="outbound" {{ request('direction') === 'outbound' ? 'selected' : '' }}>Outbound Only</option>
                    </select>
                </div>
                <div>
                    <select name="partner_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                        <option value="">All Trading Partners</option>
                        @foreach($partners as $part)
                            <option value="{{ $part->id }}" {{ request('partner_id') == $part->id ? 'selected' : '' }}>{{ $part->partner_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->hasAny(['transaction_set', 'direction', 'partner_id']))
                        <a href="{{ route('edi.transactions.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Transactions Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Control #</th>
                            <th class="px-6 py-4">Set</th>
                            <th class="px-6 py-4">Direction</th>
                            <th class="px-6 py-4">Trading Partner</th>
                            <th class="px-6 py-4">Correlated Load / Invoice</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Processed At</th>
                            <th class="px-6 py-4 text-right">Raw X12</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    <a href="{{ route('edi.transactions.show', $tx) }}" class="text-indigo-600 hover:underline">
                                        #{{ $tx->control_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-bold font-mono text-slate-800">
                                        EDI {{ $tx->transaction_set }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase {{ $tx->direction === 'inbound' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                        {{ $tx->direction === 'inbound' ? '&darr; Inbound' : '&uarr; Outbound' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-semibold text-slate-800">
                                    {{ $tx->partner->partner_name }}
                                    <span class="text-xs text-slate-400 font-mono block">[{{ $tx->partner->partner_code }}]</span>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs">
                                    @if($tx->load)
                                        <a href="{{ route('loads.show', $tx->load) }}" class="text-indigo-600 hover:underline font-bold">
                                            {{ $tx->load->load_number }}
                                        </a>
                                    @elseif($tx->invoice)
                                        <a href="{{ route('invoices.show', $tx->invoice) }}" class="text-purple-600 hover:underline font-bold">
                                            {{ $tx->invoice->invoice_number }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">None</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $txStatusClass = match($tx->status) {
                                            'processed', 'acknowledged' => 'bg-emerald-100 text-emerald-800',
                                            'error' => 'bg-rose-100 text-rose-800',
                                            default => 'bg-slate-100 text-slate-800'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $txStatusClass }}">
                                        {{ $tx->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-500">
                                    {{ $tx->processed_at ? $tx->processed_at->format('M d, Y H:i:s') : $tx->created_at->diffForHumans() }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('edi.transactions.show', $tx) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-mono font-semibold text-slate-700 hover:bg-slate-50">
                                        View X12 &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No EDI transactions recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
