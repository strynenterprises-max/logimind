<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('invoices.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Invoices Dashboard</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">POD Verification &amp; Billing Review Queue (SCR-063)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Verify delivered load proof-of-delivery documents before invoice generation (BR-006). Unverified PODs block billing.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('invoices.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Generate Invoice
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">POD Pending Delivery</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['pod_pending'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Delivered, awaiting driver upload</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">POD Received (Needs Review)</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-sky-600">{{ $metrics['pod_received'] }}</dd>
                <div class="mt-1 text-xs text-sky-600 font-medium">Uploaded by driver, ready to verify</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Verified &amp; Ready To Invoice</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['pod_verified_ready'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Ready for immediate billing</div>
            </div>
        </div>

        <!-- Review Queue Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Load #</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Customer</th>
                            <th class="px-6 py-4">Driver</th>
                            <th class="px-6 py-4">POD Status</th>
                            <th class="px-6 py-4">Exempt (BR-006)</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($reviewQueue as $load)
                            @php
                                $podDoc = $load->documents->where('category', 'proof_of_delivery')->first();
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="{{ route('loads.show', $load) }}" class="text-indigo-600 hover:underline">
                                        {{ $load->load_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize bg-slate-100 text-slate-800">
                                        {{ str_replace('_', ' ', $load->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-900">{{ $load->customer->name ?? 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-700">
                                    {{ $load->driver->full_name ?? 'Unassigned' }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($load->is_pod_verified)
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                            &check; Verified
                                        </span>
                                    @elseif($podDoc)
                                        <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-bold text-sky-800">
                                            Uploaded ({{ $podDoc->file_name }})
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                            Awaiting Driver Upload
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold">
                                    @if($load->customer?->exempt_pod_requirement)
                                        <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Yes (Exempt)</span>
                                    @else
                                        <span class="text-slate-400">No (Required)</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    @if($podDoc)
                                        <a href="{{ route('documents.signed_url', $podDoc) }}" target="_blank" class="text-xs text-slate-600 hover:text-slate-900 font-medium">
                                            Inspect POD
                                        </a>
                                    @endif

                                    @if(!$load->is_pod_verified)
                                        <form action="{{ route('billing.verify_pod', $load) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-500 shadow-sm">
                                                Verify POD &rarr;
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('invoices.store') }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="load_id" value="{{ $load->id }}">
                                            <button type="submit" class="rounded bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm">
                                                Generate Invoice &rarr;
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                    No delivered freight currently waiting in the POD review queue.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($reviewQueue->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $reviewQueue->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
