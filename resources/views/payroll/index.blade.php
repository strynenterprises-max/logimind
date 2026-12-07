<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Driver Settlement Payroll Workbench (SCR-070)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Calculate gross pay (mileage, percentage, hourly), accessorials, fuel card deductions, and approve settlements (BR-008).
                </p>
            </div>
            @canPermission('payroll.settlement.generate')
                <div class="mt-4 sm:mt-0 flex gap-2">
                    <a href="{{ route('payroll.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                        + Generate Settlement (PRL-01)
                    </a>
                </div>
            @endcanPermission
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
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">YTD Paid Settlements</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">${{ number_format($metrics['total_settled_ytd'], 2) }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">Disbursed driver earnings</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Approval</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-purple-600">{{ $metrics['pending_approval'] }}</dd>
                <div class="mt-1 text-xs text-purple-600 font-medium">Statements awaiting manager signoff</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Approved Ready to Pay</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">${{ number_format($metrics['approved_unpaid'], 2) }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Approved net pay ready for check/ACH</div>
            </div>
        </div>

        <!-- Settlements Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Settlement #</th>
                            <th class="px-6 py-4">Driver Name</th>
                            <th class="px-6 py-4">Pay Period</th>
                            <th class="px-6 py-4">Total Miles</th>
                            <th class="px-6 py-4">Gross Pay</th>
                            <th class="px-6 py-4">Deductions</th>
                            <th class="px-6 py-4">Net Settlement</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($settlements as $set)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold">
                                    <a href="{{ route('payroll.show', $set) }}" class="text-indigo-600 hover:underline">
                                        {{ $set->settlement_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 font-medium text-slate-900">
                                    {{ $set->driver->full_name }}
                                    <span class="text-xs text-slate-400 block capitalize">({{ str_replace('_', ' ', $set->driver->driver_type) }})</span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-700">
                                    {{ $set->pay_period_start->format('M d') }} &ndash; {{ $set->pay_period_end->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs">
                                    {{ number_format($set->total_miles) }} mi
                                </td>
                                <td class="px-6 py-4 font-mono text-xs font-medium text-slate-900">
                                    ${{ number_format($set->gross_pay, 2) }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-rose-600">
                                    -${{ number_format($set->total_deductions, 2) }}
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-emerald-600 text-sm">
                                    ${{ number_format($set->net_pay, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $setStatusClass = match($set->status) {
                                            'draft' => 'bg-slate-100 text-slate-700',
                                            'approved' => 'bg-purple-100 text-purple-800',
                                            'paid' => 'bg-emerald-100 text-emerald-800',
                                            'void' => 'bg-rose-100 text-rose-800 line-through',
                                            default => 'bg-slate-100 text-slate-800'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $setStatusClass }}">
                                        {{ str_replace('_', ' ', $set->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('payroll.show', $set) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                    No driver settlement statements recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($settlements->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $settlements->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
