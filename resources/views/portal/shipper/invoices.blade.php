<x-portal-layout title="Invoices & Statements - Shipper Portal">
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Billing Statements &amp; Invoices</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Review freight invoices, payment terms, and open balances for <strong>{{ $portalUser->customer->name ?? 'Your Account' }}</strong>.
                </p>
            </div>
            <div class="mt-4 sm:mt-0">
                <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-2 text-right">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-amber-800 block">Current Balance Due</span>
                    <span class="text-xl font-bold font-mono text-amber-700">${{ number_format($totalBalanceDue, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Invoices Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Invoice #</th>
                            <th class="px-6 py-4">Shipment Load #</th>
                            <th class="px-6 py-4">Issue Date</th>
                            <th class="px-6 py-4">Due Date</th>
                            <th class="px-6 py-4">Total Amount</th>
                            <th class="px-6 py-4">Balance Due</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($invoices as $inv)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    {{ $inv->invoice_number }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-indigo-600">
                                    {{ $inv->load->load_number ?? 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">
                                    {{ $inv->issue_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-900 font-semibold">
                                    {{ $inv->due_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    ${{ number_format($inv->total_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 font-mono font-bold {{ (float)$inv->balance_due > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                                    ${{ number_format($inv->balance_due, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $statusClass = match($inv->status) {
                                            'paid' => 'bg-emerald-100 text-emerald-800',
                                            'partially_paid' => 'bg-amber-100 text-amber-800',
                                            'sent', 'approved' => 'bg-blue-100 text-blue-800',
                                            default => 'bg-slate-100 text-slate-800'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $statusClass }}">
                                        {{ str_replace('_', ' ', $inv->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if($inv->load)
                                        <a href="{{ route('portal.shipper.loads.show', $inv->load) }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                                            View Shipment &rarr;
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No invoices issued for your account yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($invoices->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    </div>
</x-portal-layout>
