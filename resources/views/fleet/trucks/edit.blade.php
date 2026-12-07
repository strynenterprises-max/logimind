<x-app-layout>
    <div class="space-y-6">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('fleet.trucks.show', $truck) }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Unit #{{ $truck->unit_number }}</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Edit Truck #{{ $truck->unit_number }}</h1>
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

        <form action="{{ route('fleet.trucks.update', $truck) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Vehicle Identification</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Unit Number *</label>
                        <input type="text" name="unit_number" value="{{ old('unit_number', $truck->unit_number) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">VIN (17 Characters) *</label>
                        <input type="text" name="vin" value="{{ old('vin', $truck->vin) }}" required maxlength="17" class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                        <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="available" {{ old('status', $truck->status) === 'available' ? 'selected' : '' }}>Available</option>
                            <option value="assigned" {{ old('status', $truck->status) === 'assigned' ? 'selected' : '' }}>Assigned</option>
                            <option value="in_service" {{ old('status', $truck->status) === 'in_service' ? 'selected' : '' }}>In Service</option>
                            <option value="in_maintenance" {{ old('status', $truck->status) === 'in_maintenance' ? 'selected' : '' }}>In Maintenance</option>
                            <option value="out_of_service" {{ old('status', $truck->status) === 'out_of_service' ? 'selected' : '' }}>Out of Service</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Make</label>
                        <input type="text" name="make" value="{{ old('make', $truck->make) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Model</label>
                        <input type="text" name="model" value="{{ old('model', $truck->model) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Year</label>
                        <input type="number" name="year" value="{{ old('year', $truck->year) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Truck Type *</label>
                        <select name="truck_type" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="semi_tractor" {{ old('truck_type', $truck->truck_type) === 'semi_tractor' ? 'selected' : '' }}>Semi Tractor</option>
                            <option value="day_cab" {{ old('truck_type', $truck->truck_type) === 'day_cab' ? 'selected' : '' }}>Day Cab</option>
                            <option value="box_truck" {{ old('truck_type', $truck->truck_type) === 'box_truck' ? 'selected' : '' }}>Box Truck</option>
                            <option value="hotshot" {{ old('truck_type', $truck->truck_type) === 'hotshot' ? 'selected' : '' }}>Hotshot</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Current Odometer *</label>
                        <input type="number" name="current_odometer" value="{{ old('current_odometer', $truck->current_odometer) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Fuel Type *</label>
                        <select name="fuel_type" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="diesel" {{ old('fuel_type', $truck->fuel_type) === 'diesel' ? 'selected' : '' }}>Diesel</option>
                            <option value="cng" {{ old('fuel_type', $truck->fuel_type) === 'cng' ? 'selected' : '' }}>CNG</option>
                            <option value="electric" {{ old('fuel_type', $truck->fuel_type) === 'electric' ? 'selected' : '' }}>Electric</option>
                            <option value="hybrid" {{ old('fuel_type', $truck->fuel_type) === 'hybrid' ? 'selected' : '' }}>Hybrid</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">License Plate</label>
                        <input type="text" name="license_plate" value="{{ old('license_plate', $truck->license_plate) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm uppercase font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">License State</label>
                        <input type="text" name="license_plate_state" value="{{ old('license_plate_state', $truck->license_plate_state) }}" maxlength="2" class="w-full rounded-xl border-slate-300 text-sm shadow-sm uppercase">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Annual Inspection Expiration</label>
                        <input type="date" name="annual_inspection_expiration_date" value="{{ old('annual_inspection_expiration_date', $truck->annual_inspection_expiration_date?->format('Y-m-d')) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Registration Expiration</label>
                        <input type="date" name="registration_expiration_date" value="{{ old('registration_expiration_date', $truck->registration_expiration_date?->format('Y-m-d')) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assigned Driver</label>
                        <select name="assigned_driver_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">Leave Unassigned</option>
                            @foreach($availableDrivers as $drv)
                                <option value="{{ $drv->id }}" {{ old('assigned_driver_id', $truck->assigned_driver_id) == $drv->id ? 'selected' : '' }}>
                                    {{ $drv->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('fleet.trucks.show', $truck) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">Update Truck</button>
            </div>
        </form>
    </div>
</x-app-layout>
