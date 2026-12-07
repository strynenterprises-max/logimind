<x-app-layout>
    <div class="space-y-6">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('drivers.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Drivers</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Add Driver Record (SCR-030)</h1>
                <p class="mt-1 text-sm text-slate-500">Register company driver or owner-operator with CDL & medical card credentials.</p>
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

        <form action="{{ route('drivers.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Personal & Contact Info -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Personal &amp; Contact Details</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">First Name *</label>
                        <input type="text" name="first_name" value="{{ old('first_name') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Last Name *</label>
                        <input type="text" name="last_name" value="{{ old('last_name') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Mobile Phone *</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="e.g. 312-555-0199" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Emergency Contact Phone</label>
                        <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Employment & Pay Structure -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Employment &amp; Settlement Pay Structure</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Driver Type *</label>
                        <select name="driver_type" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="company_driver" selected>Company Driver (W-2)</option>
                            <option value="owner_operator">Owner Operator (1099)</option>
                            <option value="team_lead">Team Lead</option>
                            <option value="team_co">Team Co-Driver</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Pay Type *</label>
                        <select name="pay_type" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="per_mile" selected>Per Mile ($/mi)</option>
                            <option value="percentage">Percentage of Load (%)</option>
                            <option value="hourly">Hourly ($/hr)</option>
                            <option value="flat">Flat Weekly / Daily ($)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Pay Rate *</label>
                        <input type="number" step="0.01" name="pay_rate" value="{{ old('pay_rate', 0.65) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                        <select name="status" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="active" selected>Active</option>
                            <option value="onboarding">Onboarding</option>
                            <option value="on_leave">On Leave</option>
                            <option value="suspended">Suspended</option>
                            <option value="terminated">Terminated</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Hire Date</label>
                        <input type="date" name="hire_date" value="{{ old('hire_date', date('Y-m-d')) }}" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assign Tractor Unit</label>
                        <select name="truck_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">Leave Unassigned</option>
                            @foreach($availableTrucks as $truck)
                                <option value="{{ $truck->id }}" {{ old('truck_id') == $truck->id ? 'selected' : '' }}>
                                    Unit #{{ $truck->unit_number }} ({{ $truck->make }} {{ $truck->model }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- CDL & Medical Safety Compliance (BR-003) -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Safety &amp; Qualification Credentials (BR-003)</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">CDL Number *</label>
                        <input type="text" name="cdl_number" value="{{ old('cdl_number') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">CDL State *</label>
                        <input type="text" name="cdl_state" value="{{ old('cdl_state', 'IL') }}" required maxlength="2" class="w-full rounded-xl border-slate-300 text-sm shadow-sm uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">CDL Expiration Date *</label>
                        <input type="date" name="cdl_expiration_date" value="{{ old('cdl_expiration_date') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">DOT Medical Card Expiry *</label>
                        <input type="date" name="medical_card_expiration_date" value="{{ old('medical_card_expiration_date') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('drivers.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">Save Driver Record</button>
            </div>
        </form>
    </div>
</x-app-layout>
