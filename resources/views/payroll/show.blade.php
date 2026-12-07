<x-app-layout>
    <div class="space-y-6" x-data="{ payModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('payroll.index') }}" class="text-indigo-600 hover:underline">&larr; Payroll Workbench</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700">{{ $settlement->settlement_number }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $settlement->settlement_number }}</h1>
                    @php
                        $setStatusClass = match($settlement->status) {
                            'draft' => 'bg-slate-100 text-slate-700',
                            'approved' => 'bg-purple-100 text-purple-800',
                            'paid' => 'bg-emerald-100 text-emerald-800',
                            'void' => 'bg-rose-100 text-rose-800 line-through',
                            default => 'bg-slate-100 text-slate-800'
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $setStatusClass }}">
                        {{ str_replace('_', ' ', $settlement->status) }}
                    </span>
                    @if($settlement->approved_at)
                        <span class="text-xs font-medium text-purple-700 bg-purple-50 px-2.5 py-0.5 rounded border border-purple-200">
                            Approved by {{ $settlement->approver->name ?? 'Manager' }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Action Controls -->
            <div class="mt-4 sm:mt-0 flex flex-wrap items-center gap-2">
                @canPermission('payroll.settlement.approve')
                    @if($settlement->status === 'draft')
                        <form action="{{ route('payroll.approve', $settlement) }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-xl bg-purple-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-purple-500 transition">
                                &check; Approve Statement
                            </button>
                        </form>
                    @endif

                    @if($settlement->status === 'approved')
                        <button type="button" @click="payModal = true" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500 transition">
                            Finalize Payment (PRL-02)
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

        <!-- Summary Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Earnings & Deductions -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Settlement Load Earnings Items -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Load Deliveries &amp; Earnings</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-3">Description / Load</th>
                                    <th class="px-4 py-3">Pay Type</th>
                                    <th class="px-4 py-3">Quantity</th>
                                    <th class="px-4 py-3">Rate</th>
                                    <th class="px-4 py-3 text-right">Gross Pay ($)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($settlement->items as $item)
                                    <tr>
                                        <td class="px-4 py-3 font-medium text-slate-900">{{ $item->description }}</td>
                                        <td class="px-4 py-3 capitalize text-slate-600">{{ str_replace('_', ' ', $item->pay_type) }}</td>
                                        <td class="px-4 py-3 font-mono">{{ number_format($item->quantity, 1) }}</td>
                                        <td class="px-4 py-3 font-mono">${{ number_format($item->rate, 2) }}</td>
                                        <td class="px-4 py-3 font-mono font-bold text-slate-900 text-right">${{ number_format($item->amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-4 text-center text-slate-400">No freight delivery items on this settlement.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Deductions Table -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Expenses &amp; Payee Deductions</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-3">Deduction Type</th>
                                    <th class="px-4 py-3">Description</th>
                                    <th class="px-4 py-3">Ref / Card #</th>
                                    <th class="px-4 py-3 text-right">Deduction ($)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($settlement->deductions as $ded)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold uppercase text-slate-800">{{ str_replace('_', ' ', $ded->deduction_type) }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $ded->description }}</td>
                                        <td class="px-4 py-3 font-mono text-slate-500">{{ $ded->reference_number ?? '-' }}</td>
                                        <td class="px-4 py-3 font-mono font-bold text-rose-600 text-right">-${{ number_format($ded->amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-4 text-center text-slate-400">No deductions applied.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Col: Driver Profile & Net Pay Box -->
            <div class="space-y-6">
                <!-- Driver Info Card -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Payee Driver</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Driver Name:</span>
                            <span class="font-bold text-slate-900">{{ $settlement->driver->full_name }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Employment Type:</span>
                            <span class="capitalize text-slate-800">{{ str_replace('_', ' ', $settlement->driver->driver_type) }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Pay Structure:</span>
                            <span class="font-mono text-slate-800">{{ $settlement->driver->pay_type }} @ ${{ $settlement->driver->pay_rate }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Pay Period:</span>
                            <span class="font-bold text-slate-800">{{ $settlement->pay_period_start->format('M d') }} &ndash; {{ $settlement->pay_period_end->format('M d, Y') }}</span>
                        </div>
                        @if($settlement->payment_reference)
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Payment Ref:</span>
                                <span class="font-mono font-bold text-emerald-700">{{ $settlement->payment_reference }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Grand Net Pay Card -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Settlement Calculation</h2>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Total Miles Logged:</span>
                            <span class="font-mono font-bold">{{ number_format($settlement->total_miles) }} mi</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Gross Earnings:</span>
                            <span class="font-mono font-bold text-slate-900">${{ number_format($settlement->gross_pay, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Total Deductions:</span>
                            <span class="font-mono font-bold text-rose-600">-${{ number_format($settlement->total_deductions, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-3 text-sm font-bold bg-emerald-50 p-2.5 rounded-xl border border-emerald-200 text-slate-900">
                            <span>Net Settlement Pay:</span>
                            <span class="font-mono text-emerald-700 text-base">${{ number_format($settlement->net_pay, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Finalize Payment Modal -->
        <div x-show="payModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Finalize Settlement Payment (PRL-02)</h3>
                <p class="text-xs text-slate-500">
                    Disbursing net earnings of <strong class="font-mono text-emerald-600 font-bold">${{ number_format($settlement->net_pay, 2) }}</strong> to {{ $settlement->driver->full_name }}.
                </p>

                <form action="{{ route('payroll.finalize', $settlement) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Check / ACH Trace Reference # *</label>
                        <input type="text" name="payment_reference" required placeholder="e.g. ACH-9922001 or Check #4491" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="payModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500">Confirm Payment Disbursed</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
