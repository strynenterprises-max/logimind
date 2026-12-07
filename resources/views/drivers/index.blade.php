<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Driver Management &amp; Safety Dashboard (SCR-030)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Track drivers, pay rates, assigned tractors, CDL/medical card compliance (BR-003 safety lock).
                </p>
            </div>
            @canPermission('drivers.driver.create')
                <div class="mt-4 sm:mt-0">
                    <a href="{{ route('drivers.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                        + Add Driver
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
            <form method="GET" action="{{ route('drivers.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div class="sm:col-span-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search driver name, phone, email, CDL #..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="onboarding" {{ request('status') === 'onboarding' ? 'selected' : '' }}>Onboarding</option>
                        <option value="on_leave" {{ request('status') === 'on_leave' ? 'selected' : '' }}>On Leave</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        <option value="terminated" {{ request('status') === 'terminated' ? 'selected' : '' }}>Terminated</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="w-full rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('drivers.index') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Drivers Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Driver Name</th>
                            <th class="px-6 py-4">Type</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Pay Structure</th>
                            <th class="px-6 py-4">Assigned Truck</th>
                            <th class="px-6 py-4">CDL / Med Card Expiry</th>
                            <th class="px-6 py-4">Safety Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($drivers as $driver)
                            @php
                                $isCompliant = $driver->isComplianceValid();
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <a href="{{ route('drivers.show', $driver) }}" class="font-bold text-slate-900 hover:text-indigo-600">
                                        {{ $driver->full_name }}
                                    </a>
                                    <div class="text-xs text-slate-400">{{ $driver->phone ?? 'No phone' }} &bull; {{ $driver->email ?? 'No email' }}</div>
                                </td>
                                <td class="px-6 py-4 capitalize text-slate-700 text-xs font-medium">
                                    {{ str_replace('_', ' ', $driver->driver_type) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $driver->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                                        {{ str_replace('_', ' ', $driver->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs font-mono font-medium text-slate-900">
                                    @if($driver->pay_type === 'per_mile')
                                        ${{ number_format($driver->pay_rate, 2) }}/mi
                                    @elseif($driver->pay_type === 'percentage')
                                        {{ number_format($driver->pay_rate, 1) }}% of Load
                                    @elseif($driver->pay_type === 'hourly')
                                        ${{ number_format($driver->pay_rate, 2) }}/hr
                                    @else
                                        ${{ number_format($driver->pay_rate, 2) }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-800">
                                    {{ $driver->assignedTruck ? "Unit #{$driver->assignedTruck->unit_number}" : 'Unassigned' }}
                                </td>
                                <td class="px-6 py-4 text-xs space-y-0.5">
                                    <div>CDL: {{ $driver->cdl_expiration_date ? $driver->cdl_expiration_date->format('M d, Y') : 'Missing' }}</div>
                                    <div class="text-slate-500">Med: {{ $driver->medical_card_expiration_date ? $driver->medical_card_expiration_date->format('M d, Y') : 'Missing' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    @if($isCompliant)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 border border-emerald-200">
                                            &check; Cleared
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 border border-rose-200">
                                            &excl; Expired Lock
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <a href="{{ route('drivers.show', $driver) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">View</a>
                                    @canPermission('drivers.driver.edit')
                                        <a href="{{ route('drivers.edit', $driver) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">Edit</a>
                                    @endcanPermission
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No drivers found matching criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($drivers->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $drivers->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
