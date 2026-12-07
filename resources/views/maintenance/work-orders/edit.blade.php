<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('maintenance.work_orders.show', $workOrder) }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to {{ $workOrder->work_order_number }}</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Edit Work Order: {{ $workOrder->work_order_number }}</h1>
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

        <form action="{{ route('maintenance.work_orders.update', $workOrder) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Work Order Details</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                        <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="open" {{ old('status', $workOrder->status) === 'open' ? 'selected' : '' }}>Open</option>
                            <option value="in_progress" {{ old('status', $workOrder->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="waiting_for_parts" {{ old('status', $workOrder->status) === 'waiting_for_parts' ? 'selected' : '' }}>Waiting for Parts</option>
                            <option value="cancelled" {{ old('status', $workOrder->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Priority *</label>
                        <select name="priority" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="low" {{ old('priority', $workOrder->priority) === 'low' ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ old('priority', $workOrder->priority) === 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high" {{ old('priority', $workOrder->priority) === 'high' ? 'selected' : '' }}>High</option>
                            <option value="critical" {{ old('priority', $workOrder->priority) === 'critical' ? 'selected' : '' }}>Critical (Out of Service)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Maintenance Type *</label>
                        <select name="maintenance_type" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="preventative" {{ old('maintenance_type', $workOrder->maintenance_type) === 'preventative' ? 'selected' : '' }}>Preventative (PM)</option>
                            <option value="repair" {{ old('maintenance_type', $workOrder->maintenance_type) === 'repair' ? 'selected' : '' }}>Repair</option>
                            <option value="breakdown" {{ old('maintenance_type', $workOrder->maintenance_type) === 'breakdown' ? 'selected' : '' }}>Breakdown</option>
                            <option value="tire" {{ old('maintenance_type', $workOrder->maintenance_type) === 'tire' ? 'selected' : '' }}>Tires</option>
                            <option value="inspection" {{ old('maintenance_type', $workOrder->maintenance_type) === 'inspection' ? 'selected' : '' }}>Inspection</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assigned Mechanic</label>
                        <select name="assigned_mechanic_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">Unassigned</option>
                            @foreach($mechanics as $mech)
                                <option value="{{ $mech->id }}" {{ old('assigned_mechanic_id', $workOrder->assigned_mechanic_id) == $mech->id ? 'selected' : '' }}>
                                    {{ $mech->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 pt-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Repair Description *</label>
                        <textarea name="description" rows="3" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">{{ old('description', $workOrder->description) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Shop / Vendor</label>
                        <input type="text" name="vendor_or_shop_name" value="{{ old('vendor_or_shop_name', $workOrder->vendor_or_shop_name) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('maintenance.work_orders.show', $workOrder) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">Save Changes</button>
            </div>
        </form>
    </div>
</x-app-layout>
