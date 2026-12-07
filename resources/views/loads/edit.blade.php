<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('loads.show', $load) }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Load {{ $load->load_number }}</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Edit Load: {{ $load->load_number }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Update freight terms, assigned assets, and pricing. (Rejected if load is Invoiced or Paid).
                </p>
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <p class="font-semibold">Please correct the following errors:</p>
                <ul class="list-disc list-inside mt-1 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('loads.update', $load) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Section 1: Customer & Specs -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Load Details &amp; Customer</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Customer / Broker *</label>
                        <select name="customer_id" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ old('customer_id', $load->customer_id) == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Customer Reference / PO #</label>
                        <input type="text" name="reference_number" value="{{ old('reference_number', $load->reference_number) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Equipment Type *</label>
                        <select name="equipment_type" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="dry_van" {{ old('equipment_type', $load->equipment_type) == 'dry_van' ? 'selected' : '' }}>53' Dry Van</option>
                            <option value="reefer" {{ old('equipment_type', $load->equipment_type) == 'reefer' ? 'selected' : '' }}>53' Refrigerated (Reefer)</option>
                            <option value="flatbed" {{ old('equipment_type', $load->equipment_type) == 'flatbed' ? 'selected' : '' }}>48'/53' Flatbed</option>
                            <option value="step_deck" {{ old('equipment_type', $load->equipment_type) == 'step_deck' ? 'selected' : '' }}>Step Deck</option>
                            <option value="power_only" {{ old('equipment_type', $load->equipment_type) == 'power_only' ? 'selected' : '' }}>Power Only</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Loaded Miles</label>
                        <input type="number" step="0.1" name="total_miles" value="{{ old('total_miles', $load->total_miles) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Empty Miles</label>
                        <input type="number" step="0.1" name="empty_miles" value="{{ old('empty_miles', $load->empty_miles) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Section 2: Pricing -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Freight Rates &amp; Charges (USD)</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Base Freight Rate *</label>
                        <input type="number" step="0.01" name="base_rate" value="{{ old('base_rate', $load->base_rate) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Fuel Surcharge (FSC)</label>
                        <input type="number" step="0.01" name="fuel_surcharge" value="{{ old('fuel_surcharge', $load->fuel_surcharge) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Accessorials</label>
                        <input type="number" step="0.01" name="accessorial_rate" value="{{ old('accessorial_rate', $load->accessorial_rate) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Section 3: Asset Assignment -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Assigned Assets</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assigned Driver</label>
                        <select name="driver_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">Unassigned</option>
                            @foreach($drivers as $driver)
                                <option value="{{ $driver->id }}" {{ old('driver_id', $load->driver_id) == $driver->id ? 'selected' : '' }}>
                                    {{ $driver->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assigned Tractor</label>
                        <select name="truck_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">Unassigned</option>
                            @foreach($trucks as $truck)
                                <option value="{{ $truck->id }}" {{ old('truck_id', $load->truck_id) == $truck->id ? 'selected' : '' }}>
                                    Unit #{{ $truck->unit_number }} ({{ $truck->make }} {{ $truck->model }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assigned Trailer</label>
                        <select name="trailer_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">Unassigned</option>
                            @foreach($trailers as $trailer)
                                <option value="{{ $trailer->id }}" {{ old('trailer_id', $load->trailer_id) == $trailer->id ? 'selected' : '' }}>
                                    Trailer #{{ $trailer->unit_number }} ({{ $trailer->trailer_type }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Special Driver Instructions</label>
                        <textarea name="special_instructions" rows="2" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">{{ old('special_instructions', $load->special_instructions) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Internal Notes</label>
                        <textarea name="internal_notes" rows="2" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">{{ old('internal_notes', $load->internal_notes) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('loads.show', $load) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
