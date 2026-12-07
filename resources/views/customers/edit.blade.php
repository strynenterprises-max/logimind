<x-app-layout>
    <div class="space-y-6">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('customers.show', $customer) }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to {{ $customer->name }}</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Edit Customer: {{ $customer->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">Update company credentials, payment terms, or billing settings.</p>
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

        <form action="{{ route('customers.update', $customer) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Company Information</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Company / Shipper Name *</label>
                        <input type="text" name="name" value="{{ old('name', $customer->name) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Customer Code</label>
                        <input type="text" name="code" value="{{ old('code', $customer->code) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                        <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="active" {{ old('status', $customer->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="hold" {{ old('status', $customer->status) === 'hold' ? 'selected' : '' }}>On Hold</option>
                            <option value="lead" {{ old('status', $customer->status) === 'lead' ? 'selected' : '' }}>Lead</option>
                            <option value="inactive" {{ old('status', $customer->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Billing Email</label>
                        <input type="email" name="billing_email" value="{{ old('billing_email', $customer->billing_email) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Main Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Payment Terms (Days) *</label>
                        <input type="number" name="payment_terms_days" value="{{ old('payment_terms_days', $customer->payment_terms_days) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Credit Limit ($ USD) *</label>
                        <input type="number" step="0.01" name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div class="flex items-center pt-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="exempt_pod_requirement" value="1" {{ old('exempt_pod_requirement', $customer->exempt_pod_requirement) ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600">
                            <span class="text-xs font-semibold text-slate-700">Exempt from POD Requirement (BR-006)</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4 pt-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Address Line 1</label>
                        <input type="text" name="address_line1" value="{{ old('address_line1', $customer->address_line1) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">City</label>
                        <input type="text" name="city" value="{{ old('city', $customer->city) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">State</label>
                        <input type="text" name="state" value="{{ old('state', $customer->state) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('customers.show', $customer) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">Update Customer</button>
            </div>
        </form>
    </div>
</x-app-layout>
