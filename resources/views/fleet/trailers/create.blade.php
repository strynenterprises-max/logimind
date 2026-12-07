<x-app-layout>
    <div class="space-y-6">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('fleet.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Fleet</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Register Trailer / Chassis (SCR-040)</h1>
                <p class="mt-1 text-sm text-slate-500">Record trailer type, length, liftgate option, and annual safety inspection dates.</p>
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('fleet.trailers.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Trailer Specifications</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Trailer Unit # *</label>
                        <input type="text" name="unit_number" value="{{ old('unit_number') }}" required placeholder="e.g. T-5301" class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">VIN</label>
                        <input type="text" name="vin" value="{{ old('vin') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Trailer Type *</label>
                        <select name="trailer_type" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="dry_van" selected>53' Dry Van</option>
                            <option value="reefer">53' Refrigerated (Reefer)</option>
                            <option value="flatbed">Flatbed</option>
                            <option value="step_deck">Step Deck</option>
                            <option value="lowboy">Lowboy / RGN</option>
                            <option value="tanker">Liquid Tanker</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                        <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="available" selected>Available</option>
                            <option value="assigned">Assigned</option>
                            <option value="in_service">In Service</option>
                            <option value="in_maintenance">In Maintenance</option>
                            <option value="out_of_service">Out of Service</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Length (Feet) *</label>
                        <input type="number" name="length_feet" value="{{ old('length_feet', 53) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Make</label>
                        <input type="text" name="make" value="{{ old('make', 'Wabash') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Model</label>
                        <input type="text" name="model" value="{{ old('model', 'DuraPlate') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Year</label>
                        <input type="number" name="year" value="{{ old('year', date('Y')) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Annual Inspection Expiration</label>
                        <input type="date" name="annual_inspection_expiration_date" value="{{ old('annual_inspection_expiration_date') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Registration Expiration</label>
                        <input type="date" name="registration_expiration_date" value="{{ old('registration_expiration_date') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div class="flex items-center pt-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="has_liftgate" value="1" class="rounded border-slate-300 text-indigo-600">
                            <span class="text-xs font-semibold text-slate-700">Equipped with Hydraulic Liftgate</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('fleet.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">Save Trailer</button>
            </div>
        </form>
    </div>
</x-app-layout>
