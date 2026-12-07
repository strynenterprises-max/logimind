<x-app-layout>
    <div class="space-y-6" x-data="loadBuilder()">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('loads.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Load Board</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Load Builder & Stop Sequence Editor (SCR-011)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Construct multi-stop freight route, assign assets, and calculate freight rates. Auto-generates sequential ID (LD-YYYYMM-XXXX).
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

        <form action="{{ route('loads.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Section 1: Customer & Contract Information -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">1. Customer & Load Specifications</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Customer / Broker *</label>
                        <select name="customer_id" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select Customer...</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }} (Terms: {{ $customer->payment_terms_days }}d)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Customer Reference / PO #</label>
                        <input type="text" name="reference_number" value="{{ old('reference_number') }}" placeholder="e.g. PO-998822" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Equipment Type *</label>
                        <select name="equipment_type" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="dry_van" {{ old('equipment_type') == 'dry_van' ? 'selected' : '' }}>53' Dry Van</option>
                            <option value="reefer" {{ old('equipment_type') == 'reefer' ? 'selected' : '' }}>53' Refrigerated (Reefer)</option>
                            <option value="flatbed" {{ old('equipment_type') == 'flatbed' ? 'selected' : '' }}>48'/53' Flatbed</option>
                            <option value="step_deck" {{ old('equipment_type') == 'step_deck' ? 'selected' : '' }}>Step Deck</option>
                            <option value="power_only" {{ old('equipment_type') == 'power_only' ? 'selected' : '' }}>Power Only</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Initial Status *</label>
                        <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="draft" selected>Draft</option>
                            <option value="quoted">Quoted</option>
                            <option value="booked">Booked</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Loaded Miles</label>
                        <input type="number" step="0.1" name="total_miles" value="{{ old('total_miles', 0) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Empty (Deadhead) Miles</label>
                        <input type="number" step="0.1" name="empty_miles" value="{{ old('empty_miles', 0) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                </div>
            </div>

            <!-- Section 2: Multi-Stop Routing Sequence -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="sm:flex sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">2. Stop Routing Sequence (Pickups & Deliveries)</h2>
                        <p class="text-xs text-slate-500">A load must contain at least one pickup and one delivery stop.</p>
                    </div>
                    <button type="button" @click="addStop()" class="inline-flex items-center gap-1 rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                        + Add Stop / Waypoint
                    </button>
                </div>

                <div class="space-y-4">
                    <template x-for="(stop, index) in stops" :key="index">
                        <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-3 relative">
                            <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                <span class="font-semibold text-sm text-slate-800 flex items-center gap-2">
                                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-900 text-[10px] font-bold text-white" x-text="index + 1"></span>
                                    <span x-text="stop.stop_type === 'pickup' ? 'Pickup Location' : (stop.stop_type === 'delivery' ? 'Delivery Location' : 'Waypoint')"></span>
                                </span>
                                <div class="flex items-center gap-2">
                                    <select :name="`stops[${index}][stop_type]`" x-model="stop.stop_type" class="rounded-lg border-slate-300 text-xs py-1">
                                        <option value="pickup">Pickup</option>
                                        <option value="delivery">Delivery</option>
                                        <option value="waypoint">Waypoint</option>
                                    </select>
                                    <button type="button" x-show="stops.length > 2" @click="removeStop(index)" class="text-xs text-rose-600 hover:text-rose-800">
                                        Remove
                                    </button>
                                </div>
                            </div>

                            <input type="hidden" :name="`stops[${index}][stop_sequence]`" :value="index + 1">

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Facility / Shipper Name *</label>
                                    <input type="text" :name="`stops[${index}][facility_name]`" x-model="stop.facility_name" required placeholder="e.g. Acme Cold Storage Terminal" class="w-full rounded-lg border-slate-300 text-xs">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Address Line 1 *</label>
                                    <input type="text" :name="`stops[${index}][address_line1]`" x-model="stop.address_line1" required placeholder="e.g. 100 Logistics Blvd" class="w-full rounded-lg border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">City *</label>
                                    <input type="text" :name="`stops[${index}][city]`" x-model="stop.city" required placeholder="Chicago" class="w-full rounded-lg border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">State *</label>
                                    <input type="text" :name="`stops[${index}][state]`" x-model="stop.state" required placeholder="IL" class="w-full rounded-lg border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Postal Code *</label>
                                    <input type="text" :name="`stops[${index}][postal_code]`" x-model="stop.postal_code" required placeholder="60601" class="w-full rounded-lg border-slate-300 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Pickup / Delivery Ref #</label>
                                    <input type="text" :name="`stops[${index}][reference_numbers]`" x-model="stop.reference_numbers" placeholder="PU# 44991" class="w-full rounded-lg border-slate-300 text-xs">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Section 3: Commodity Details -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">3. Cargo & Commodity Specifications</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Commodity Description *</label>
                        <input type="text" name="commodities[0][description]" value="{{ old('commodities.0.description', 'General Freight') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Total Weight (LBS)</label>
                        <input type="number" step="1" name="commodities[0][weight_lbs]" value="{{ old('commodities.0.weight_lbs', 42000) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Pallet / Piece Count</label>
                        <input type="number" name="commodities[0][piece_count]" value="{{ old('commodities.0.piece_count', 24) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Packaging Type</label>
                        <select name="commodities[0][packaging_type]" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="pallets">Standard Pallets</option>
                            <option value="boxes">Boxes / Cartons</option>
                            <option value="crates">Crates</option>
                            <option value="bulk">Bulk</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Temperature (&deg;F)</label>
                        <input type="number" step="0.1" name="commodities[0][temperature_required]" value="{{ old('commodities.0.temperature_required') }}" placeholder="e.g. 34.0" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex items-center pt-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="commodities[0][is_hazardous]" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-semibold text-rose-700">Hazardous Material (HAZMAT)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Section 4: Freight Pricing & Rate Engine -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">4. Financial Terms & Freight Charges (USD)</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Base Freight Rate *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 text-sm">$</span>
                            <input type="number" step="0.01" name="base_rate" x-model.number="baseRate" required class="w-full pl-7 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Fuel Surcharge (FSC)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 text-sm">$</span>
                            <input type="number" step="0.01" name="fuel_surcharge" x-model.number="fuelSurcharge" class="w-full pl-7 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Accessorials (Detention/Lumper)</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 text-sm">$</span>
                            <input type="number" step="0.01" name="accessorial_rate" x-model.number="accessorialRate" class="w-full pl-7 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Total Gross Rate</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-500 text-sm font-bold">$</span>
                            <input type="text" readonly :value="totalRate().toFixed(2)" class="w-full pl-7 rounded-xl border-slate-200 bg-slate-50 text-sm font-bold text-slate-900 shadow-sm">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 5: Asset Assignment (Optional at Build) -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">5. Fleet Asset Assignment (Optional at Creation)</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assign Driver</label>
                        <select name="driver_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Leave Unassigned</option>
                            @foreach($drivers as $driver)
                                <option value="{{ $driver->id }}" {{ old('driver_id') == $driver->id ? 'selected' : '' }}>
                                    {{ $driver->full_name }} ({{ str_replace('_', ' ', $driver->driver_type) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assign Tractor / Truck</label>
                        <select name="truck_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Leave Unassigned</option>
                            @foreach($trucks as $truck)
                                <option value="{{ $truck->id }}" {{ old('truck_id') == $truck->id ? 'selected' : '' }}>
                                    Unit #{{ $truck->unit_number }} ({{ $truck->make }} {{ $truck->model }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assign Trailer</label>
                        <select name="trailer_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Leave Unassigned</option>
                            @foreach($trailers as $trailer)
                                <option value="{{ $trailer->id }}" {{ old('trailer_id') == $trailer->id ? 'selected' : '' }}>
                                    Trailer #{{ $trailer->unit_number }} ({{ $trailer->trailer_type }} - {{ $trailer->length_feet }}')
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Special Driver Instructions</label>
                        <textarea name="special_instructions" rows="2" placeholder="e.g. Check in at guard shack with PU reference #, PPE required" class="w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Internal Dispatch Notes</label>
                        <textarea name="internal_notes" rows="2" placeholder="Private internal notes (not visible on broker rate confirmations)" class="w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea>
                    </div>
                </div>
            </div>

            <!-- Submit Controls -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('loads.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    Create &amp; Finalize Load
                </button>
            </div>
        </form>
    </div>

    <script>
        function loadBuilder() {
            return {
                baseRate: {{ old('base_rate', 2500) }},
                fuelSurcharge: {{ old('fuel_surcharge', 350) }},
                accessorialRate: {{ old('accessorial_rate', 0) }},
                totalRate() {
                    return Number(this.baseRate || 0) + Number(this.fuelSurcharge || 0) + Number(this.accessorialRate || 0);
                },
                stops: [
                    {
                        stop_type: 'pickup',
                        facility_name: '{{ old('stops.0.facility_name', '') }}',
                        address_line1: '{{ old('stops.0.address_line1', '') }}',
                        city: '{{ old('stops.0.city', '') }}',
                        state: '{{ old('stops.0.state', '') }}',
                        postal_code: '{{ old('stops.0.postal_code', '') }}',
                        reference_numbers: '{{ old('stops.0.reference_numbers', '') }}'
                    },
                    {
                        stop_type: 'delivery',
                        facility_name: '{{ old('stops.1.facility_name', '') }}',
                        address_line1: '{{ old('stops.1.address_line1', '') }}',
                        city: '{{ old('stops.1.city', '') }}',
                        state: '{{ old('stops.1.state', '') }}',
                        postal_code: '{{ old('stops.1.postal_code', '') }}',
                        reference_numbers: '{{ old('stops.1.reference_numbers', '') }}'
                    }
                ],
                addStop() {
                    this.stops.push({
                        stop_type: 'delivery',
                        facility_name: '',
                        address_line1: '',
                        city: '',
                        state: '',
                        postal_code: '',
                        reference_numbers: ''
                    });
                },
                removeStop(index) {
                    if (this.stops.length > 2) {
                        this.stops.splice(index, 1);
                    }
                }
            };
        }
    </script>
</x-app-layout>
