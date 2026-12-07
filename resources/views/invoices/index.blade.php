<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Invoicing Dashboard (SCR-060)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Accounts receivable, draft generation, manager approval gates, and customer delivery billing.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
                <a href="{{ route('billing.pod_review') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition flex items-center gap-1.5">
                    <span class="flex h-2 w-2 rounded-full bg-sky-500"></span>
                    POD Review Queue (SCR-063)
                </a>
                <a href="{{ route('payments.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    Cash Allocations (SCR-062)
                </a>
                @canPermission('invoices.invoice.create')
                    <a href="{{ route('invoices.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                        + Generate Invoice (INV-01)
                    </a>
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

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Billed Revenue</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">${{ number_format($metrics['total_billed'], 2) }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">All active customer invoices</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Outstanding A/R Balance</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">${{ number_format($metrics['open_balance'], 2) }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Unpaid customer invoices</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Collected Cash</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">${{ number_format($metrics['paid_total'], 2) }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Fully paid invoices</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Manager Approval</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-purple-600">{{ $metrics['pending_approval'] }}</dd>
                <div class="mt-1 text-xs text-purple-600 font-medium">Draft / Pending approval</div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('invoices.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Invoice #, Customer, Load #..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Sent</option>
                        <option value="partially_paid" {{ request('status') === 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
                        <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="void" {{ request('status') === 'void' ? 'selected' : '' }}>Void</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('invoices.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Invoices Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Invoice #</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Customer</th>
                            <th class="px-6 py-4">Load #</th>
                            <th class="px-6 py-4">Total Amount</th>
                            <th class="px-6 py-4">Balance Due</th>
                            <th class="px-6 py-4">Due Date</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($invoices as $invoice)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="{{ route('invoices.show', $invoice) }}" class="text-indigo-600 hover:underline">
                                        {{ $invoice->invoice_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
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
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $statusClass }}">
                                        {{ str_replace('_', ' ', $invoice->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-slate-900">{{ $invoice->customer->name }}</div>
                                    <div class="text-xs text-slate-400">Net {{ $invoice->payment_terms_days }} Days</div>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs">
                                    <a href="{{ route('loads.show', $invoice->load) }}" class="text-slate-700 hover:text-indigo-600 hover:underline">
                                        {{ $invoice->load->load_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-slate-900">
                                    ${{ number_format($invoice->total_amount, 2) }}
                                </td>
                                <td class="px-6 py-4 font-mono font-medium {{ (float)$invoice->balance_due > 0 ? 'text-amber-600' : 'text-slate-400' }}">
                                    ${{ number_format($invoice->balance_due, 2) }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">
                                    {{ $invoice->due_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('invoices.show', $invoice) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">View</a>
                                    @if(!$invoice->isImmutable())
                                        <a href="{{ route('invoices.edit', $invoice) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Edit</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No customer invoices found matching filters.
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
</x-app-layout>
