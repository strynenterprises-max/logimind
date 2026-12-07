<x-app-layout>
    <div class="space-y-6" x-data="{ qualModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('drivers.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Drivers</a>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $driver->full_name }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $driver->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                        {{ str_replace('_', ' ', $driver->status) }}
                    </span>
                    @if($driver->isComplianceValid())
                        <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">&check; Compliance Cleared</span>
                    @else
                        <span class="text-xs font-semibold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">&excl; Expired CDL/Med Card</span>
                    @endif
                </div>
            </div>

            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('drivers.edit', $driver) }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">
                    Edit Profile
                </a>
                <a href="{{ route('loads.create') }}?driver_id={{ $driver->id }}" class="rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm">
                    + Dispatch Load
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Col 1: Driver Overview -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Employment &amp; Contact</h2>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Driver Type:</span>
                        <span class="font-medium text-slate-900 capitalize">{{ str_replace('_', ' ', $driver->driver_type) }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Phone:</span>
                        <span class="text-slate-800">{{ $driver->phone }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Email:</span>
                        <span class="text-slate-800">{{ $driver->email ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Pay Structure:</span>
                        <span class="font-mono font-bold text-slate-900">
                            @if($driver->pay_type === 'per_mile')
                                ${{ number_format($driver->pay_rate, 2) }} / mile
                            @elseif($driver->pay_type === 'percentage')
                                {{ number_format($driver->pay_rate, 1) }}% of Gross
                            @else
                                ${{ number_format($driver->pay_rate, 2) }} ({{ $driver->pay_type }})
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Assigned Tractor:</span>
                        <span class="font-mono font-bold text-indigo-600">
                            {{ $driver->assignedTruck ? "Unit #{$driver->assignedTruck->unit_number} ({$driver->assignedTruck->make})" : 'Unassigned' }}
                        </span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Emergency Contact:</span>
                        <span class="text-slate-800">{{ $driver->emergency_contact_name ?? 'None' }} ({{ $driver->emergency_contact_phone ?? '-' }})</span>
                    </div>
                </div>
            </div>

            <!-- Col 2 & 3: Qualifications & Safety Compliance -->
            <div class="lg:col-span-2 rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Safety Qualifications &amp; Endorsements (BR-003)</h2>
                        <p class="text-xs text-slate-500">CDL, DOT Medical, TWIC, Hazmat, MVR checks.</p>
                    </div>
                    <button type="button" @click="qualModal = true" class="rounded-xl bg-indigo-50 border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                        + Add Qualification
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                        <thead class="bg-slate-50 font-semibold text-slate-600">
                            <tr>
                                <th class="px-4 py-2">Qualification Type</th>
                                <th class="px-4 py-2">ID / License #</th>
                                <th class="px-4 py-2">Issuing Authority</th>
                                <th class="px-4 py-2">Expiration Date</th>
                                <th class="px-4 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($driver->qualifications as $qual)
                                @php $isExp = $qual->isExpired(); @endphp
                                <tr>
                                    <td class="px-4 py-2.5 font-bold uppercase text-slate-900">{{ str_replace('_', ' ', $qual->qualification_type) }}</td>
                                    <td class="px-4 py-2.5 font-mono">{{ $qual->identifier_number ?? '-' }}</td>
                                    <td class="px-4 py-2.5">{{ $qual->issuing_authority ?? '-' }}</td>
                                    <td class="px-4 py-2.5 {{ $isExp ? 'text-rose-600 font-bold' : '' }}">
                                        {{ $qual->expiration_date ? $qual->expiration_date->format('M d, Y') : 'No Expiry' }}
                                    </td>
                                    <td class="px-4 py-2.5">
                                        @if($isExp)
                                            <span class="bg-rose-100 text-rose-800 px-2 py-0.5 rounded font-semibold text-[10px]">EXPIRED</span>
                                        @else
                                            <span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded font-semibold text-[10px] capitalize">{{ $qual->verification_status }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-4 text-center text-slate-400">No qualification documents recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Qualification Modal -->
        <div x-show="qualModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Add Driver Qualification</h3>
                <form action="{{ route('drivers.qualifications.store', $driver) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Qualification Type *</label>
                        <select name="qualification_type" class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="cdl">Commercial Driver's License (CDL)</option>
                            <option value="medical_card">DOT Medical Examiner's Certificate</option>
                            <option value="twic">TWIC Card</option>
                            <option value="hazmat">Hazardous Materials Endorsement</option>
                            <option value="tanker">Tanker Endorsement</option>
                            <option value="drug_test">Negative Drug &amp; Alcohol Screening</option>
                            <option value="mvr">Motor Vehicle Record (MVR)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Identifier / Certificate #</label>
                        <input type="text" name="identifier_number" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Issuing Authority / State</label>
                        <input type="text" name="issuing_authority" placeholder="e.g. IL Secretary of State" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Issue Date</label>
                            <input type="date" name="issue_date" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Expiration Date</label>
                            <input type="date" name="expiration_date" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                        <select name="verification_status" class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="verified">Verified</option>
                            <option value="pending">Pending</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="qualModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm">Save Qualification</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
