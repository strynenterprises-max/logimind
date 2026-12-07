<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('edi.transactions.index') }}" class="text-indigo-600 hover:underline">&larr; EDI Transaction Log</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700">Ctrl #{{ $transaction->control_number }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">EDI {{ $transaction->transaction_set }} &bull; Ctrl #{{ $transaction->control_number }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize bg-slate-100 text-slate-800">
                        {{ $transaction->direction }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $transaction->status === 'processed' || $transaction->status === 'acknowledged' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                        {{ $transaction->status }}
                    </span>
                </div>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                @if($transaction->load)
                    <a href="{{ route('loads.show', $transaction->load) }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                        View Correlated Load ({{ $transaction->load->load_number }}) &rarr;
                    </a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Raw X12 Content & Segment Elements Table -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Raw X12 Content Viewer -->
                <div class="rounded-2xl bg-slate-900 p-6 shadow-xl border border-slate-800 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                        <h2 class="text-xs font-mono font-bold uppercase tracking-wider text-slate-400">Raw X12 Interchange Stream (BR-015 Audited)</h2>
                        <span class="text-[10px] font-mono text-slate-500">SHA-256: {{ substr($transaction->idempotency_hash, 0, 16) }}...</span>
                    </div>

                    <pre class="text-xs font-mono text-emerald-400 overflow-x-auto whitespace-pre-wrap leading-relaxed select-all bg-black/40 p-4 rounded-xl border border-slate-800">{{ $transaction->raw_content }}</pre>
                </div>

                <!-- Parsed Segment Elements Table -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Parsed X12 Segments &amp; Elements</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-mono">
                            <thead class="bg-slate-50 font-bold text-slate-600">
                                <tr>
                                    <th class="px-4 py-2.5">Seq</th>
                                    <th class="px-4 py-2.5">Tag</th>
                                    <th class="px-4 py-2.5">Elements Breakdown</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($transaction->segments as $seg)
                                    <tr>
                                        <td class="px-4 py-2 text-slate-400">{{ $seg->segment_index + 1 }}</td>
                                        <td class="px-4 py-2 font-bold text-indigo-600">{{ $seg->segment_tag }}</td>
                                        <td class="px-4 py-2 text-slate-800 space-x-1">
                                            @foreach($seg->elements as $eIdx => $elem)
                                                @if($eIdx > 0)
                                                    <span class="inline-block bg-slate-100 px-1.5 py-0.5 rounded text-slate-700 border border-slate-200">
                                                        <span class="text-[9px] text-slate-400">#{{ $eIdx }}:</span>{{ $elem }}
                                                    </span>
                                                @endif
                                            @endforeach
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-4 text-center text-slate-400">No segmented elements stored.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Col: Trading Partner & Metadata -->
            <div class="space-y-6">
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">EDI Partner &amp; Identifiers</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Trading Partner:</span>
                            <span class="font-bold text-slate-900">{{ $transaction->partner->partner_name }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Partner Code:</span>
                            <span class="font-mono text-indigo-600 font-bold">{{ $transaction->partner->partner_code }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Transaction Set:</span>
                            <span class="font-mono font-bold text-slate-900">X12 {{ $transaction->transaction_set }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Control #:</span>
                            <span class="font-mono text-slate-800">{{ $transaction->control_number }}</span>
                        </div>
                        @if($transaction->ack_control_number)
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">997 Ack Control #:</span>
                                <span class="font-mono font-bold text-emerald-700">{{ $transaction->ack_control_number }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Direction:</span>
                            <span class="uppercase font-semibold text-slate-800">{{ $transaction->direction }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Ingested At:</span>
                            <span class="text-slate-800">{{ $transaction->created_at->format('M d, Y H:i:s') }}</span>
                        </div>
                    </div>
                </div>

                @if($transaction->load)
                    <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                        <h2 class="text-base font-semibold text-slate-900">Ingested Load</h2>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Load Number:</span>
                                <a href="{{ route('loads.show', $transaction->load) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                    {{ $transaction->load->load_number }}
                                </a>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Load Status:</span>
                                <span class="capitalize text-slate-800">{{ $transaction->load->status }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Reference #:</span>
                                <span class="font-mono text-slate-800">{{ $transaction->load->reference_number }}</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
