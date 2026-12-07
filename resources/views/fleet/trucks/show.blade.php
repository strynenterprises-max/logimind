<x-app-layout>
    <div class="space-y-6">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('fleet.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Fleet</a>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">Truck #{{ $truck->unit_number }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $truck->status === 'available' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                        {{ str_replace('_', ' ', $truck->status) }}
                    </span>
                </div>
            </div>

            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('fleet.trucks.edit', $truck) }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">
                    Edit Unit
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Specs Card -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Vehicle Specifications</h2>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">VIN:</span>
                        <span class="font-mono font-bold text-slate-900">{{ $truck->vin }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Make / Model / Year:</span>
                        <span class="font-medium text-slate-900">{{ $truck->year }} {{ $truck->make }} {{ $truck->model }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Type:</span>
                        <span class="capitalize text-slate-800">{{ str_replace('_', ' ', $truck->truck_type) }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">License Plate:</span>
                        <span class="font-mono text-slate-900">{{ $truck->license_plate ?? 'None' }} ({{ $truck->license_plate_state }})</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Current Odometer:</span>
                        <span class="font-mono font-bold text-slate-900">{{ number_format($truck->current_odometer) }} miles</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Assigned Driver:</span>
                        <span class="font-semibold text-indigo-600">{{ $truck->assignedDriver->full_name ?? 'Unassigned' }}</span>
                    </div>
                </div>
            </div>

            <!-- Compliance Card -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Safety &amp; Compliance Expirations</h2>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">DOT Annual Inspection:</span>
                        <span class="font-medium text-slate-900">{{ $truck->annual_inspection_expiration_date ? $truck->annual_inspection_expiration_date->format('M d, Y') : 'Missing' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Registration Expiration:</span>
                        <span class="font-medium text-slate-900">{{ $truck->registration_expiration_date ? $truck->registration_expiration_date->format('M d, Y') : 'Missing' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Insurance Certificate:</span>
                        <span class="font-medium text-slate-900">{{ $truck->insurance_expiration_date ? $truck->insurance_expiration_date->format('M d, Y') : 'Missing' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
