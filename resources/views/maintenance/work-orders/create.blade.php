<x-app-layout>
    <div class="space-y-6" x-data="workOrderBuilder()">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('maintenance.work_orders.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Work Orders</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Open Maintenance Work Order (MNT-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Schedule shop repairs, PM services, or roadside breakdown fixes. Critical work orders flag vehicles Out of Service (BR-014).
                </p>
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

        <form action="{{ route('maintenance.work_orders.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Equipment & Priority -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Vehicle &amp; Repair Priority</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Tractor / Truck Unit</label>
                        <select name="truck_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">None (Trailer or Shop Only)</option>
                            @foreach($trucks as $trk)
                                <option value="{{ $trk->id }}" {{ request('truck_id') == $trk->id ? 'selected' : '' }}>
                                    Unit #{{ $trk->unit_number }} (Odo: {{ number_format($trk->current_odometer) }} mi)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Trailer Unit</label>
                        <select name="trailer_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">None</option>
                            @foreach($trailers as $tlr)
                                <option value="{{ $tlr->id }}">Trailer #{{ $tlr->unit_number }} ({{ $tlr->trailer_type }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Priority * (BR-014)</label>
                        <select name="priority" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="low">Low (Cosmetic / Non-critical)</option>
                            <option value="medium" selected>Medium (Routine)</option>
                            <option value="high">High (Service Due Soon - In Maintenance)</option>
                            <option value="critical">Critical (Out of Service - Locks Dispatch)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Maintenance Type *</label>
                        <select name="maintenance_type" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="preventative" selected>Preventative Maintenance (PM)</option>
                            <option value="repair">Corrective Repair</option>
                            <option value="breakdown">Emergency Breakdown</option>
                            <option value="tire">Tires &amp; Alignments</option>
                            <option value="inspection">Annual DOT Inspection</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 pt-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Repair Description *</label>
                        <textarea name="description" rows="2" required placeholder="Describe issue or PM service requirement..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm">{{ request('description') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Vendor / Repair Shop</label>
                        <input type="text" name="vendor_or_shop_name" placeholder="e.g. Internal Fleet Shop or TA Truck Stop #42" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Optional Initial Parts / Labor Items -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Estimated Parts &amp; Labor Items</h2>
                        <p class="text-xs text-slate-500">Record part numbers, oil/filters, labor hours, and costs.</p>
                    </div>
                    <button type="button" @click="addItem()" class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                        + Add Part / Labor Item
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="grid grid-cols-12 gap-2 items-center rounded-xl bg-slate-50/70 p-3 border border-slate-200">
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Type</label>
                                <select :name="`items[${index}][item_type]`" x-model="item.item_type" class="w-full rounded-lg border-slate-300 text-xs">
                                    <option value="part">Part</option>
                                    <option value="labor">Labor</option>
                                    <option value="misc">Misc Fee</option>
                                </select>
                            </div>
                            <div class="col-span-5">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Description / Part #</label>
                                <input type="text" :name="`items[${index}][description]`" x-model="item.description" required class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Qty</label>
                                <input type="number" step="0.1" :name="`items[${index}][quantity]`" x-model.number="item.quantity" required class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Unit Cost ($)</label>
                                <input type="number" step="0.01" :name="`items[${index}][unit_cost]`" x-model.number="item.unit_cost" required class="w-full rounded-lg border-slate-300 text-xs font-mono">
                            </div>
                            <div class="col-span-1 flex items-center justify-end pt-3">
                                <button type="button" @click="removeItem(index)" class="text-rose-600 hover:text-rose-800 text-xs font-bold">&times;</button>
                            </div>
                        </div>
                    </template>

                    <div x-show="items.length === 0" class="py-4 text-center text-xs text-slate-400">
                        No parts or labor added yet. Items can also be added while the work order is in progress.
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('maintenance.work_orders.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">
                    Open Work Order (MNT-01)
                </button>
            </div>
        </form>
    </div>

    <script>
        function workOrderBuilder() {
            return {
                items: [],
                addItem() {
                    this.items.push({
                        item_type: 'part',
                        description: 'Oil Filter Replacement',
                        quantity: 1,
                        unit_cost: 45.00
                    });
                },
                removeItem(index) {
                    this.items.splice(index, 1);
                }
            };
        }
    </script>
</x-app-layout>
