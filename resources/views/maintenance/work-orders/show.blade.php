<x-app-layout>
    <div class="space-y-6" x-data="{ itemModal: false, completeModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('maintenance.work_orders.index') }}" class="text-indigo-600 hover:underline">&larr; Work Orders</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700">{{ $workOrder->work_order_number }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $workOrder->work_order_number }}</h1>
                    @php
                        $woStatusClass = match($workOrder->status) {
                            'completed' => 'bg-emerald-100 text-emerald-800',
                            'in_progress' => 'bg-blue-100 text-blue-800',
                            'waiting_for_parts' => 'bg-amber-100 text-amber-800',
                            'cancelled' => 'bg-slate-200 text-slate-600 line-through',
                            default => 'bg-slate-100 text-slate-800'
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $woStatusClass }}">
                        {{ str_replace('_', ' ', $workOrder->status) }}
                    </span>
                    @php
                        $prioClass = match($workOrder->priority) {
                            'critical' => 'bg-rose-100 text-rose-800 border-rose-200',
                            'high' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200'
                        };
                    @endphp
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold uppercase border {{ $prioClass }}">
                        Priority: {{ $workOrder->priority }}
                    </span>
                </div>
            </div>

            <!-- Action Controls -->
            <div class="mt-4 sm:mt-0 flex flex-wrap items-center gap-2">
                @if(!$workOrder->isCompleted())
                    <button type="button" @click="itemModal = true" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        + Add Part / Labor
                    </button>
                    <a href="{{ route('maintenance.work_orders.edit', $workOrder) }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        Edit Order
                    </a>
                    <button type="button" @click="completeModal = true" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500 transition">
                        &check; Complete Work Order (MNT-02)
                    </button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Summary Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Description & Line Items -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Description Card -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-3">
                    <h2 class="text-base font-semibold text-slate-900">Repair Task &amp; Scope of Work</h2>
                    <p class="text-sm text-slate-700 font-medium whitespace-pre-line">{{ $workOrder->description }}</p>
                    @if($workOrder->notes)
                        <div class="rounded-xl bg-slate-50 p-3 border border-slate-200 text-xs text-slate-600">
                            <strong>Mechanic / Completion Notes:</strong> {{ $workOrder->notes }}
                        </div>
                    @endif
                </div>

                <!-- Parts & Labor Items Table -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Parts, Labor &amp; Service Charges</h2>
                        <span class="text-xs font-mono font-bold text-slate-900">Total: ${{ number_format($workOrder->total_cost, 2) }}</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-3">Type</th>
                                    <th class="px-4 py-3">Part # / Description</th>
                                    <th class="px-4 py-3">Qty / Hours</th>
                                    <th class="px-4 py-3">Unit Cost ($)</th>
                                    <th class="px-4 py-3 text-right">Total ($)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($workOrder->items as $item)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold uppercase text-slate-800">{{ $item->item_type }}</td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ $item->description }}
                                            @if($item->part_number)
                                                <span class="font-mono text-slate-400 block">[{{ $item->part_number }}]</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-mono">{{ number_format($item->quantity, 2) }}</td>
                                        <td class="px-4 py-3 font-mono">${{ number_format($item->unit_cost, 2) }}</td>
                                        <td class="px-4 py-3 font-mono font-bold text-slate-900 text-right">${{ number_format($item->total_cost, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-4 text-center text-slate-400">No parts or labor charges logged yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end pt-2 border-t border-slate-100 text-xs text-slate-600 space-x-6">
                        <div>Parts: <strong class="font-mono text-slate-900">${{ number_format($workOrder->total_parts_cost, 2) }}</strong></div>
                        <div>Labor: <strong class="font-mono text-slate-900">${{ number_format($workOrder->total_labor_cost, 2) }}</strong></div>
                        <div>Total: <strong class="font-mono text-emerald-600 font-bold">${{ number_format($workOrder->total_cost, 2) }}</strong></div>
                    </div>
                </div>
            </div>

            <!-- Right Col: Vehicle & Mechanic Details -->
            <div class="space-y-6">
                <!-- Vehicle Info -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Vehicle Assignment</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Tractor Unit:</span>
                            <span class="font-mono font-bold text-slate-900">
                                {{ $workOrder->truck ? "Unit #{$workOrder->truck->unit_number} ({$workOrder->truck->make})" : 'None' }}
                            </span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Trailer Unit:</span>
                            <span class="font-mono font-bold text-slate-900">
                                {{ $workOrder->trailer ? "Trailer #{$workOrder->trailer->unit_number}" : 'None' }}
                            </span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Service Odometer:</span>
                            <span class="font-mono text-slate-800">{{ $workOrder->odometer_at_service ? number_format($workOrder->odometer_at_service).' mi' : 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Shop / Vendor:</span>
                            <span class="text-slate-800">{{ $workOrder->vendor_or_shop_name ?? 'Internal Shop' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Mechanic & Lifecycle -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Mechanic &amp; Schedule</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Assigned Mechanic:</span>
                            <span class="font-semibold text-slate-900">{{ $workOrder->mechanic->name ?? 'Unassigned' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Scheduled Date:</span>
                            <span class="text-slate-800">{{ $workOrder->scheduled_date ? $workOrder->scheduled_date->format('M d, Y') : 'Immediate' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Completed Date:</span>
                            <span class="font-semibold text-emerald-700">{{ $workOrder->completed_at ? $workOrder->completed_at->format('M d, Y H:i') : 'In Progress' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Opened By:</span>
                            <span class="text-slate-800">{{ $workOrder->creator->name ?? 'System' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Item Modal -->
        <div x-show="itemModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="itemModal = false">
                <h3 class="text-base font-bold text-slate-900">Add Part / Labor Item</h3>
                <form action="{{ route('maintenance.work_orders.items.store', $workOrder) }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Item Type *</label>
                            <select name="item_type" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="part">Part</option>
                                <option value="labor">Labor</option>
                                <option value="misc">Misc</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Part #</label>
                            <input type="text" name="part_number" placeholder="BF-7721" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Description *</label>
                        <input type="text" name="description" required placeholder="Brake Pad Shoe Set (Drive Axle)" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Qty / Hours *</label>
                            <input type="number" step="0.1" name="quantity" value="1" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Unit Cost ($) *</label>
                            <input type="number" step="0.01" name="unit_cost" required placeholder="120.00" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="itemModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Save Item</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Complete Order Modal (MNT-02 & BR-014) -->
        <div x-show="completeModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="completeModal = false">
                <h3 class="text-base font-bold text-slate-900">Complete Work Order (MNT-02)</h3>
                <p class="text-xs text-slate-500">
                    Completing this work order will finalize parts and labor costs, update vehicle maintenance schedules, and return the vehicle to <strong class="text-emerald-600">Available</strong> service (BR-014).
                </p>

                <form action="{{ route('maintenance.work_orders.complete', $workOrder) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Mechanic Signoff / Completion Notes</label>
                        <textarea name="notes" rows="3" placeholder="e.g. Service performed per manufacturer specs. Test driven OK." class="w-full rounded-xl border-slate-300 text-xs"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="completeModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500">Sign Off &amp; Return to Service</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
