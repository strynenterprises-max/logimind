<x-app-layout>
    <div class="space-y-6" x-data="{ voidModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('invoices.index') }}" class="text-indigo-600 hover:underline">&larr; Invoices</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700">{{ $invoice->invoice_number }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $invoice->invoice_number }}</h1>
                    @php
                        $statusClass = match($invoice->status) {
                            'draft' => 'bg-slate-100 text-slate-700',
                            'approved' => 'bg-purple-100 text-purple-800',
                            'sent' => 'bg-blue-100 text-blue-800',
                            'partially_paid' => 'bg-amber-100 text-amber-800',
                            'paid' => 'bg-emerald-100 text-emerald-800',
                            'void' => 'bg-rose-100 text-rose-800 line-through',
                            default => 'bg-slate-100 text-slate-800'
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $statusClass }}">
                        {{ str_replace('_', ' ', $invoice->status) }}
                    </span>
                    @if($invoice->approved_at)
                        <span class="text-xs font-medium text-purple-700 bg-purple-50 px-2.5 py-0.5 rounded border border-purple-200">
                            Approved by {{ $invoice->approver->name ?? 'Manager' }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Action Controls -->
            <div class="mt-4 sm:mt-0 flex flex-wrap items-center gap-2">
                @if(!$invoice->isImmutable())
                    <a href="{{ route('invoices.edit', $invoice) }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        Edit Line Items (SCR-061)
                    </a>
                @endif

                @canPermission('invoices.invoice.approve')
                    @if($invoice->status === 'draft')
                        <form action="{{ route('invoices.approve', $invoice) }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-xl bg-purple-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-purple-500 transition">
                                &check; Approve Invoice (INV-02)
                            </button>
                        </form>
                    @endif
                @endcanPermission

                @canPermission('invoices.invoice.send')
                    @if(in_array($invoice->status, ['draft', 'approved']))
                        <form action="{{ route('invoices.send', $invoice) }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                                Send to Customer (INV-03)
                            </button>
                        </form>
                    @endif
                @endcanPermission

                @canPermission('invoices.invoice.void')
                    @if(!$invoice->isPaid() && !$invoice->isVoid())
                        <button type="button" @click="voidModal = true" class="rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                            Void Invoice (BR-005)
                        </button>
                    @endif
                @endcanPermission
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Summary Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Line Items & Customer Bill-To -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Line Items Table -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Line Items &amp; Freight Services</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-3">Service / Charge Type</th>
                                    <th class="px-4 py-3">Description</th>
                                    <th class="px-4 py-3">Quantity</th>
                                    <th class="px-4 py-3">Rate ($)</th>
                                    <th class="px-4 py-3 text-right">Amount ($)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach($invoice->items as $item)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold uppercase text-slate-800">{{ str_replace('_', ' ', $item->item_type) }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $item->description }}</td>
                                        <td class="px-4 py-3 font-mono">{{ number_format($item->quantity, 2) }}</td>
                                        <td class="px-4 py-3 font-mono">${{ number_format($item->rate, 2) }}</td>
                                        <td class="px-4 py-3 font-mono font-bold text-slate-900 text-right">${{ number_format($item->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Totals Box -->
                    <div class="flex justify-end pt-4 border-t border-slate-200">
                        <div class="w-64 space-y-2 text-right text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal:</span>
                                <span class="font-mono font-bold">${{ number_format($invoice->subtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Tax:</span>
                                <span class="font-mono font-bold">${{ number_format($invoice->tax_amount, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-900 text-sm font-bold bg-slate-50 p-2 rounded-xl border border-slate-200">
                                <span>Total Amount:</span>
                                <span class="font-mono text-emerald-600">${{ number_format($invoice->total_amount, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Paid Amount:</span>
                                <span class="font-mono font-bold text-emerald-600">-${{ number_format($invoice->paid_amount, 2) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-900 font-bold border-t border-slate-200 pt-1">
                                <span>Balance Due:</span>
                                <span class="font-mono text-amber-600">${{ number_format($invoice->balance_due, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Allocations Trail (PAY-02) -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Payment Allocations &amp; Receipts (PAY-02)</h2>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($invoice->allocations as $alloc)
                            <div class="py-3 flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-slate-900 font-mono">{{ $alloc->payment->payment_number }} ({{ strtoupper($alloc->payment->payment_method) }})</div>
                                    <div class="text-slate-400">Allocated on {{ $alloc->allocated_at->format('M d, Y H:i') }} &bull; Ref: {{ $alloc->payment->reference_number ?? 'None' }}</div>
                                </div>
                                <div class="font-mono font-bold text-emerald-600">
                                    +${{ number_format($alloc->amount, 2) }}
                                </div>
                            </div>
                        @empty
                            <p class="py-3 text-center text-slate-400">No payments allocated to this invoice yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right Col: Bill-To & Load Correlation -->
            <div class="space-y-6">
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Bill-To Customer</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Customer:</span>
                            <span class="font-bold text-slate-900">{{ $invoice->customer->name }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Billing Email:</span>
                            <span class="text-slate-800">{{ $invoice->customer->billing_email ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Terms:</span>
                            <span class="font-semibold text-slate-800">Net {{ $invoice->payment_terms_days }} Days</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Issue Date:</span>
                            <span class="text-slate-800">{{ $invoice->issue_date->format('M d, Y') }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Due Date:</span>
                            <span class="font-bold text-slate-900">{{ $invoice->due_date->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Correlated Freight Load</h2>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Load #:</span>
                            <a href="{{ route('loads.show', $invoice->load) }}" class="font-mono font-bold text-indigo-600 hover:underline">
                                {{ $invoice->load->load_number }}
                            </a>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Load Status:</span>
                            <span class="font-semibold capitalize text-slate-800">{{ str_replace('_', ' ', $invoice->load->status) }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">POD Status:</span>
                            <span class="font-semibold text-emerald-700">{{ $invoice->load->is_pod_verified ? 'Verified' : 'Pending/Exempt' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Void Modal -->
        <div x-show="voidModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Void Invoice (BR-005)</h3>
                <p class="text-xs text-slate-500">
                    Voiding invoice <strong class="font-mono text-slate-800">{{ $invoice->invoice_number }}</strong> will release load <strong class="font-mono text-slate-800">{{ $invoice->load->load_number }}</strong> to allow re-billing.
                </p>

                <form action="{{ route('invoices.void', $invoice) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Reason for Void *</label>
                        <input type="text" name="reason" required placeholder="e.g. Rate dispute, reissuing with accessorial fees" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="voidModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-rose-500">Confirm Void</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
