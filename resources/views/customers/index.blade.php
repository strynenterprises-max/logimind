<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Customer Directory (SCR-020)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Manage shippers, brokers, contacts, shipping locations, and lane rate agreements.
                </p>
            </div>
            @canPermission('customers.customer.create')
                <div class="mt-4 sm:mt-0">
                    <a href="{{ route('customers.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                        + Add Customer
                    </a>
                </div>
            @endcanPermission
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Filter & Search Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('customers.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by customer name, code, email, city..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="hold" {{ request('status') === 'hold' ? 'selected' : '' }}>On Hold</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="lead" {{ request('status') === 'lead' ? 'selected' : '' }}>Lead</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('customers.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Customers Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Customer Name</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">City, State</th>
                            <th class="px-6 py-4">Payment Terms</th>
                            <th class="px-6 py-4">Credit Limit</th>
                            <th class="px-6 py-4">POD Exempt</th>
                            <th class="px-6 py-4">Loads</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($customers as $customer)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <a href="{{ route('customers.show', $customer) }}" class="font-bold text-slate-900 hover:text-indigo-600">
                                        {{ $customer->name }}
                                    </a>
                                    @if($customer->code)
                                        <span class="text-xs text-slate-400 font-mono block">[{{ $customer->code }}]</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $statusClass = match($customer->status) {
                                            'active' => 'bg-emerald-100 text-emerald-800',
                                            'hold' => 'bg-rose-100 text-rose-800',
                                            'lead' => 'bg-blue-100 text-blue-800',
                                            default => 'bg-slate-100 text-slate-800'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $statusClass }}">
                                        {{ $customer->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-slate-600">
                                    {{ $customer->city ? "{$customer->city}, {$customer->state}" : 'N/A' }}
                                </td>
                                <td class="px-6 py-4 text-slate-700">
                                    Net {{ $customer->payment_terms_days }} Days
                                </td>
                                <td class="px-6 py-4 font-mono font-medium text-slate-900">
                                    ${{ number_format($customer->credit_limit, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    @if($customer->exempt_pod_requirement)
                                        <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Exempt</span>
                                    @else
                                        <span class="text-xs text-slate-400">Required</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-slate-700 font-bold">
                                    {{ $customer->loads_count }}
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('customers.show', $customer) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">View</a>
                                    @canPermission('customers.customer.edit')
                                        <a href="{{ route('customers.edit', $customer) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Edit</a>
                                    @endcanPermission
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No customers found matching criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($customers->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $customers->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
