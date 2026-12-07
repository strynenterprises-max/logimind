<x-app-layout>
    <div class="space-y-6">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('fleet.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Fleet</a>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">Trailer #{{ $trailer->unit_number }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $trailer->status === 'available' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                        {{ str_replace('_', ' ', $trailer->status) }}
                    </span>
                </div>
            </div>

            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('fleet.trailers.edit', $trailer) }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">
                    Edit Unit
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Specs Card -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Trailer Specifications</h2>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Trailer Type:</span>
                        <span class="capitalize font-bold text-slate-900">{{ str_replace('_', ' ', $trailer->trailer_type) }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Length:</span>
                        <span class="font-mono text-slate-800">{{ $trailer->length_feet }} Feet</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">VIN:</span>
                        <span class="font-mono text-slate-800">{{ $trailer->vin ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Make / Model / Year:</span>
                        <span class="text-slate-800">{{ $trailer->year }} {{ $trailer->make }} {{ $trailer->model }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Hydraulic Liftgate:</span>
                        <span class="font-semibold text-slate-900">{{ $trailer->has_liftgate ? 'Yes' : 'No' }}</span>
                    </div>
                </div>
            </div>

            <!-- Compliance Card -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Safety &amp; Compliance Expirations</h2>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">DOT Annual Inspection:</span>
                        <span class="font-medium text-slate-900">{{ $trailer->annual_inspection_expiration_date ? $trailer->annual_inspection_expiration_date->format('M d, Y') : 'Missing' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Registration Expiration:</span>
                        <span class="font-medium text-slate-900">{{ $trailer->registration_expiration_date ? $trailer->registration_expiration_date->format('M d, Y') : 'Missing' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
