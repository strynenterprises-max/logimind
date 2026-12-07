<x-app-layout>
    <div class="space-y-6" x-data="{ contactModal: false, locationModal: false, rateModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('customers.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Customers</a>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $customer->name }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $customer->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                        {{ $customer->status }}
                    </span>
                    @if($customer->exempt_pod_requirement)
                        <span class="text-xs font-medium text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">POD Exempt</span>
                    @endif
                </div>
            </div>

            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('customers.edit', $customer) }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">
                    Edit Profile
                </a>
                <a href="{{ route('loads.create') }}?customer_id={{ $customer->id }}" class="rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm">
                    + Build Load for Customer
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- 3-Column Info & Sub-entities Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Col 1: Customer Profile Details -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Billing &amp; Account Info</h2>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Customer Code:</span>
                        <span class="font-mono text-slate-800">{{ $customer->code ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Billing Email:</span>
                        <span class="text-slate-800">{{ $customer->billing_email ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Phone:</span>
                        <span class="text-slate-800">{{ $customer->phone ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Payment Terms:</span>
                        <span class="font-semibold text-slate-800">Net {{ $customer->payment_terms_days }} Days</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Credit Limit:</span>
                        <span class="font-mono font-bold text-slate-900">${{ number_format($customer->credit_limit, 2) }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100">
                        <span class="text-slate-500">Address:</span>
                        <span class="text-slate-800 text-right">{{ $customer->address_line1 }}, {{ $customer->city }}, {{ $customer->state }} {{ $customer->postal_code }}</span>
                    </div>
                </div>
            </div>

            <!-- Col 2: Contacts -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h2 class="text-base font-semibold text-slate-900">Contacts</h2>
                    <button type="button" @click="contactModal = true" class="text-xs font-semibold text-indigo-600 hover:underline">+ Add Contact</button>
                </div>
                <div class="divide-y divide-slate-100 space-y-2 text-xs">
                    @forelse($customer->contacts as $contact)
                        <div class="pt-2 first:pt-0">
                            <div class="font-semibold text-slate-900">{{ $contact->full_name }}</div>
                            <div class="text-slate-500">{{ $contact->title ?? 'Staff' }} &bull; {{ $contact->email }} &bull; {{ $contact->phone }}</div>
                        </div>
                    @empty
                        <p class="text-slate-400 py-2">No contacts registered.</p>
                    @endforelse
                </div>
            </div>

            <!-- Col 3: Shipping Locations -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                    <h2 class="text-base font-semibold text-slate-900">Locations &amp; Terminals</h2>
                    <button type="button" @click="locationModal = true" class="text-xs font-semibold text-indigo-600 hover:underline">+ Add Location</button>
                </div>
                <div class="divide-y divide-slate-100 space-y-2 text-xs">
                    @forelse($customer->locations as $loc)
                        <div class="pt-2 first:pt-0">
                            <div class="font-semibold text-slate-900">{{ $loc->location_name }}</div>
                            <div class="text-slate-500">{{ $loc->full_address }}</div>
                        </div>
                    @empty
                        <p class="text-slate-400 py-2">No locations registered.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Lane Rate Agreements Table -->
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Contracted Lane Rate Agreements</h2>
                    <p class="text-xs text-slate-500">Agreed contract rates per lane and equipment type.</p>
                </div>
                <button type="button" @click="rateModal = true" class="rounded-xl bg-indigo-50 border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                    + Add Rate Agreement
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold text-slate-600">
                        <tr>
                            <th class="px-4 py-2">Origin</th>
                            <th class="px-4 py-2">Destination</th>
                            <th class="px-4 py-2">Equipment</th>
                            <th class="px-4 py-2">Rate Type</th>
                            <th class="px-4 py-2">Base Rate</th>
                            <th class="px-4 py-2">Effective Date</th>
                            <th class="px-4 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($customer->rateAgreements as $rate)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $rate->lane_origin_city ?? 'Any' }}, {{ $rate->lane_origin_state }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $rate->lane_dest_city ?? 'Any' }}, {{ $rate->lane_dest_state }}</td>
                                <td class="px-4 py-2.5 capitalize">{{ $rate->equipment_type }}</td>
                                <td class="px-4 py-2.5 uppercase">{{ $rate->rate_type }}</td>
                                <td class="px-4 py-2.5 font-mono font-bold text-slate-900">${{ number_format($rate->base_rate, 2) }}</td>
                                <td class="px-4 py-2.5">{{ $rate->effective_date->format('M d, Y') }}</td>
                                <td class="px-4 py-2.5 capitalize">{{ $rate->status }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-4 text-center text-slate-400">No contracted lane rate agreements found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Contact Modal -->
        <div x-show="contactModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Add Customer Contact</h3>
                <form action="{{ route('customers.contacts.store', $customer) }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">First Name *</label>
                            <input type="text" name="first_name" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Last Name *</label>
                            <input type="text" name="last_name" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Job Title</label>
                        <input type="text" name="title" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                        <input type="email" name="email" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Phone</label>
                        <input type="text" name="phone" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="contactModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm">Save Contact</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Location Modal -->
        <div x-show="locationModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Add Customer Location</h3>
                <form action="{{ route('customers.locations.store', $customer) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Location / Terminal Name *</label>
                        <input type="text" name="location_name" required placeholder="e.g. West Coast Distribution" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Address Line 1 *</label>
                        <input type="text" name="address_line1" required class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">City *</label>
                            <input type="text" name="city" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">State *</label>
                            <input type="text" name="state" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">ZIP *</label>
                            <input type="text" name="postal_code" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="locationModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm">Save Location</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Rate Modal -->
        <div x-show="rateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Add Lane Rate Agreement</h3>
                <form action="{{ route('customers.rates.store', $customer) }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Origin City/State</label>
                            <input type="text" name="lane_origin_city" placeholder="Chicago, IL" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Dest City/State</label>
                            <input type="text" name="lane_dest_city" placeholder="Atlanta, GA" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Equipment *</label>
                            <select name="equipment_type" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="dry_van">Dry Van</option>
                                <option value="reefer">Reefer</option>
                                <option value="flatbed">Flatbed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Rate Type *</label>
                            <select name="rate_type" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="flat">Flat Rate ($)</option>
                                <option value="per_mile">Per Mile ($/mi)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Base Rate ($ USD) *</label>
                        <input type="number" step="0.01" name="base_rate" required class="w-full rounded-xl border-slate-300 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Effective Date *</label>
                            <input type="date" name="effective_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Expiration Date</label>
                            <input type="date" name="expiration_date" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="rateModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm">Save Rate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
