<x-app-layout>
    <div class="space-y-6" x-data="{ recordModal: false, allocateModal: false, activePayment: null }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('invoices.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Invoices Dashboard</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Payment Processing &amp; Cash Allocation (SCR-062)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Record checks, ACH, wires, and factoring proceeds. Allocate cash balances to outstanding freight invoices (BR-009).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <button type="button" @click="recordModal = true" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Record Received Payment (PAY-01)
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <p class="font-semibold">Payment / Allocation Validation Error:</p>
                <ul class="list-disc list-inside mt-1 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Payments Ingested</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">${{ number_format($metrics['total_received'], 2) }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">All historical cash receipts</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Unallocated Cash Balance</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">${{ number_format($metrics['unallocated_cash'], 2) }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Available for invoice application</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Open Customer A/R Due</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">${{ number_format($metrics['open_ar_balance'], 2) }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Outstanding unpaid balances</div>
            </div>
        </div>

        <!-- Payments Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Recorded Customer Payments</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Payment #</th>
                            <th class="px-6 py-4">Customer</th>
                            <th class="px-6 py-4">Method &amp; Ref #</th>
                            <th class="px-6 py-4">Total Amount</th>
                            <th class="px-6 py-4">Unallocated Cash</th>
                            <th class="px-6 py-4">Payment Date</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($payments as $pmt)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    {{ $pmt->payment_number }}
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-800">
                                    {{ $pmt->customer->name }}
                                </td>
                                <td class="px-6 py-4 text-xs space-y-0.5">
                                    <div class="font-bold uppercase text-slate-900">{{ $pmt->payment_method }}</div>
                                    <div class="text-slate-400 font-mono">{{ $pmt->reference_number ? "Ref: {$pmt->reference_number}" : 'No Ref' }}</div>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    ${{ number_format($pmt->amount, 2) }}
                                </td>
                                <td class="px-6 py-4 font-mono font-semibold {{ (float)$pmt->unallocated_amount > 0 ? 'text-emerald-600' : 'text-slate-400' }}">
                                    ${{ number_format($pmt->unallocated_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">
                                    {{ $pmt->payment_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $pmtStatusClass = match($pmt->status) {
                                            'received' => 'bg-blue-100 text-blue-800',
                                            'partially_allocated' => 'bg-amber-100 text-amber-800',
                                            'allocated' => 'bg-emerald-100 text-emerald-800',
                                            default => 'bg-slate-100 text-slate-800'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $pmtStatusClass }}">
                                        {{ str_replace('_', ' ', $pmt->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    @if((float)$pmt->unallocated_amount > 0)
                                        <button type="button" @click="activePayment = {{ json_encode($pmt) }}; allocateModal = true" class="rounded bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm">
                                            Allocate Cash &rarr;
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400 font-medium">Fully Applied</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No customer payments recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($payments->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>

        <!-- Record Payment Modal -->
        <div x-show="recordModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Record Customer Payment (PAY-01)</h3>
                <form action="{{ route('payments.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Customer / Shipper *</label>
                        <select name="customer_id" required class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="">Select Customer...</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Amount ($ USD) *</label>
                            <input type="number" step="0.01" name="amount" required placeholder="0.00" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Payment Method *</label>
                            <select name="payment_method" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="check">Check</option>
                                <option value="ach">ACH</option>
                                <option value="wire">Wire</option>
                                <option value="factoring">Factoring Remit</option>
                                <option value="credit_card">Credit Card</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Reference / Check #</label>
                            <input type="text" name="reference_number" placeholder="CHK-1002" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Payment Date *</label>
                            <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Internal Notes</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Cleared bank account on Monday" class="w-full rounded-xl border-slate-300 text-xs"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="recordModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Save Payment</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Allocate Cash Modal (BR-009) -->
        <div x-show="allocateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Allocate Cash to Invoice (PAY-02)</h3>
                <p class="text-xs text-slate-500">
                    Applying funds from payment <strong class="font-mono text-slate-800" x-text="activePayment?.payment_number"></strong>.
                    Available balance: <strong class="font-mono text-emerald-600" x-text="'$' + Number(activePayment?.unallocated_amount || 0).toFixed(2)"></strong> (BR-009).
                </p>

                <form :action="`/payments/${activePayment?.id}/allocate`" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Target Invoice with Open Balance *</label>
                        <select name="invoice_id" required class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="">Select Invoice...</option>
                            @foreach($openInvoices as $inv)
                                <option value="{{ $inv->id }}">
                                    {{ $inv->invoice_number }} &bull; {{ $inv->customer->name }} (Balance Due: ${{ number_format($inv->balance_due, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Allocation Amount ($ USD) *</label>
                        <input type="number" step="0.01" name="amount" required :max="activePayment?.unallocated_amount" class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Allocation Notes</label>
                        <input type="text" name="notes" placeholder="e.g. Paid in full per check remittance" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="allocateModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Apply Allocation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
