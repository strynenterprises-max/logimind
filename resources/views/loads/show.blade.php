<x-app-layout>
    <div class="space-y-6" x-data="{ transitionModal: false, targetStatus: '', addStopModal: false, uploadDocModal: false }">
        <!-- Breadcrumb & Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('loads.index') }}" class="text-indigo-600 hover:underline">&larr; Load Board</a>
                    <span>/</span>
                    <span class="font-mono text-slate-700">{{ $load->load_number }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $load->load_number }}</h1>
                    @php
                        $statusStyles = [
                            'draft' => 'bg-slate-100 text-slate-700',
                            'quoted' => 'bg-blue-100 text-blue-700',
                            'booked' => 'bg-indigo-100 text-indigo-700',
                            'planned' => 'bg-purple-100 text-purple-700',
                            'assigned' => 'bg-cyan-100 text-cyan-700',
                            'dispatched' => 'bg-amber-100 text-amber-700',
                            'en_route_to_pickup' => 'bg-amber-100 text-amber-700',
                            'at_pickup' => 'bg-amber-200 text-amber-800',
                            'loaded' => 'bg-blue-100 text-blue-700',
                            'in_transit' => 'bg-blue-200 text-blue-800',
                            'at_delivery' => 'bg-teal-100 text-teal-800',
                            'delivered' => 'bg-emerald-100 text-emerald-800',
                            'pod_pending' => 'bg-yellow-100 text-yellow-800',
                            'pod_received' => 'bg-sky-100 text-sky-800',
                            'pod_verified' => 'bg-emerald-200 text-emerald-900',
                            'ready_to_invoice' => 'bg-teal-200 text-teal-900',
                            'invoiced' => 'bg-indigo-200 text-indigo-900',
                            'paid' => 'bg-green-100 text-green-800',
                            'exception' => 'bg-rose-100 text-rose-800 animate-pulse',
                            'cancelled' => 'bg-slate-200 text-slate-600 line-through',
                        ];
                    @endphp
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold capitalize {{ $statusStyles[$load->status] ?? 'bg-slate-100 text-slate-800' }}">
                        {{ str_replace('_', ' ', $load->status) }}
                    </span>
                    @if($load->is_pod_verified)
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-200">
                            &check; POD Verified
                        </span>
                    @endif
                </div>
            </div>

            <!-- Actions Bar -->
            <div class="mt-4 sm:mt-0 flex flex-wrap items-center gap-2">
                @canPermission('loads.load.edit')
                    @if(!in_array($load->status, ['invoiced', 'paid']))
                        <a href="{{ route('loads.edit', $load) }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                            Edit Details
                        </a>
                    @endif
                @endcanPermission

                @canPermission('loads.status.update')
                    @if(!empty($allowedTransitions))
                        <div class="flex items-center gap-1 bg-slate-900 p-1 rounded-xl text-white">
                            <span class="text-xs font-semibold px-2">Transition:</span>
                            @foreach($allowedTransitions as $target)
                                <button type="button" @click="targetStatus = '{{ $target }}'; transitionModal = true" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-500 capitalize transition">
                                    &rarr; {{ str_replace('_', ' ', $target) }}
                                </button>
                            @endforeach
                        </div>
                    @else
                        <span class="text-xs text-slate-400 italic font-medium px-2">Terminal State</span>
                    @endif
                @endcanPermission
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Summary Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Cols: Routing, Stops & Cargo -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Stops Sequence Card -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="text-base font-semibold text-slate-900">Stop Routing Sequence (STP-01)</h2>
                        <button type="button" @click="addStopModal = true" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                            + Add Stop
                        </button>
                    </div>

                    <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-3 before:bottom-3 before:w-0.5 before:bg-slate-200">
                        @foreach($load->stops as $stop)
                            <div class="relative">
                                <span class="absolute -left-6 top-1 flex h-5 w-5 items-center justify-center rounded-full {{ $stop->status === 'completed' ? 'bg-emerald-600 text-white' : ($stop->status === 'arrived' ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-700') }} text-[10px] font-bold">
                                    {{ $stop->stop_sequence }}
                                </span>

                                <div class="rounded-xl border border-slate-200 p-4 bg-slate-50/50 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded {{ $stop->stop_type === 'pickup' ? 'bg-indigo-100 text-indigo-800' : ($stop->stop_type === 'delivery' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-800') }}">
                                                {{ $stop->stop_type }}
                                            </span>
                                            <h3 class="font-semibold text-sm text-slate-900">{{ $stop->facility_name }}</h3>
                                        </div>
                                        <span class="text-xs font-medium capitalize text-slate-500">
                                            Status: <strong class="text-slate-800">{{ $stop->status }}</strong>
                                        </span>
                                    </div>

                                    <p class="text-xs text-slate-600">{{ $stop->full_address }}</p>

                                    @if($stop->reference_numbers)
                                        <div class="text-xs text-slate-500">
                                            <span class="font-medium">Ref #:</span> {{ $stop->reference_numbers }}
                                        </div>
                                    @endif

                                    <!-- Actuals and Controls -->
                                    <div class="pt-2 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="text-slate-500 space-x-3">
                                            <span>Arr: {{ $stop->actual_arrival_at ? $stop->actual_arrival_at->format('M d, H:i') : 'Pending' }}</span>
                                            <span>Dep: {{ $stop->actual_departure_at ? $stop->actual_departure_at->format('M d, H:i') : 'Pending' }}</span>
                                        </div>
                                        <form action="{{ route('loads.stops.update', [$load, $stop]) }}" method="POST" class="inline-flex items-center gap-1">
                                            @csrf
                                            @method('PUT')
                                            @if($stop->status === 'pending')
                                                <input type="hidden" name="status" value="arrived">
                                                <input type="hidden" name="actual_arrival_at" value="{{ now() }}">
                                                <button type="submit" class="rounded bg-amber-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-amber-500">Mark Arrived</button>
                                            @elseif($stop->status === 'arrived')
                                                <input type="hidden" name="status" value="completed">
                                                <input type="hidden" name="actual_departure_at" value="{{ now() }}">
                                                <button type="submit" class="rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-500">Mark Completed</button>
                                            @endif
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Commodities & Special Instructions -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Commodity &amp; Freight Specifications</h2>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-2">Description</th>
                                    <th class="px-4 py-2">Weight</th>
                                    <th class="px-4 py-2">Pieces</th>
                                    <th class="px-4 py-2">Packaging</th>
                                    <th class="px-4 py-2">Temp (&deg;F)</th>
                                    <th class="px-4 py-2">Hazmat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @forelse($load->commodities as $comm)
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $comm->description }}</td>
                                        <td class="px-4 py-2.5">{{ $comm->weight_lbs ? number_format($comm->weight_lbs).' lbs' : '-' }}</td>
                                        <td class="px-4 py-2.5">{{ $comm->piece_count ?? '-' }}</td>
                                        <td class="px-4 py-2.5 capitalize">{{ $comm->packaging_type }}</td>
                                        <td class="px-4 py-2.5">{{ $comm->temperature_required ? $comm->temperature_required.' °F' : 'Ambient' }}</td>
                                        <td class="px-4 py-2.5">
                                            @if($comm->is_hazardous)
                                                <span class="text-rose-600 font-bold uppercase text-[10px]">HAZMAT</span>
                                            @else
                                                <span class="text-slate-400">No</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-3 text-center text-slate-400">No commodities recorded</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($load->special_instructions)
                        <div class="rounded-xl bg-amber-50 p-3 border border-amber-200 text-xs text-amber-900">
                            <strong>Driver Instructions:</strong> {{ $load->special_instructions }}
                        </div>
                    @endif
                </div>

                <!-- Attached Documents (DOC-01) -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Attached Documents (DOC-01)</h2>
                            <p class="text-xs text-slate-500">Rate Cons, BOLs, PODs, Scale Tickets. Download via signed temporary URLs.</p>
                        </div>
                        <button type="button" @click="uploadDocModal = true" class="rounded-xl bg-indigo-50 border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                            + Upload Document
                        </button>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($load->documents as $doc)
                            <div class="py-3 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600 text-xs font-bold uppercase">
                                        {{ substr($doc->file_name, strrpos($doc->file_name, '.') + 1) }}
                                    </div>
                                    <div>
                                        <div class="text-xs font-semibold text-slate-900">{{ $doc->file_name }}</div>
                                        <div class="text-[11px] text-slate-400">
                                            {{ str_replace('_', ' ', $doc->category) }} &bull; {{ number_format($doc->file_size_bytes / 1024, 1) }} KB &bull; {{ $doc->created_at->format('M d, Y H:i') }}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($doc->category === 'proof_of_delivery')
                                        @if($doc->status === 'verified')
                                            <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Verified</span>
                                        @else
                                            <form action="{{ route('documents.verify_pod', $doc) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="rounded bg-emerald-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-emerald-500">
                                                    Verify POD
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                    <a href="{{ route('documents.signed_url', $doc) }}" target="_blank" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        Download (Signed)
                                    </a>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-slate-400">No documents attached to this load yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right Col: Financials, Asset Assignments, Status Audit Trail -->
            <div class="space-y-6">
                <!-- Customer & Financial Card -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Customer &amp; Revenue</h2>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Customer:</span>
                            <span class="font-semibold text-slate-900">{{ $load->customer->name }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Reference / PO:</span>
                            <span class="font-mono text-slate-800">{{ $load->reference_number ?? 'None' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Base Freight Rate:</span>
                            <span class="font-mono text-slate-900">${{ number_format($load->base_rate, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Fuel Surcharge (FSC):</span>
                            <span class="font-mono text-slate-900">${{ number_format($load->fuel_surcharge, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Accessorials:</span>
                            <span class="font-mono text-slate-900">${{ number_format($load->accessorial_rate, 2) }}</span>
                        </div>
                        <div class="flex justify-between py-2 text-sm font-bold text-slate-900 bg-slate-50 px-2 rounded-lg">
                            <span>Total Gross Revenue:</span>
                            <span class="font-mono text-emerald-600">${{ number_format($load->total_rate, 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Assigned Assets -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Assigned Fleet Assets</h2>
                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Driver:</span>
                            <span class="font-semibold text-slate-900">{{ $load->driver->full_name ?? 'Unassigned' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Tractor Unit:</span>
                            <span class="font-mono font-semibold text-slate-900">{{ $load->truck ? "Unit #{$load->truck->unit_number}" : 'Unassigned' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Trailer Unit:</span>
                            <span class="font-mono font-semibold text-slate-900">{{ $load->trailer ? "Trailer #{$load->trailer->unit_number}" : 'Unassigned' }}</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Dispatcher:</span>
                            <span class="text-slate-800">{{ $load->dispatcher->name ?? 'System' }}</span>
                        </div>
                    </div>
                </div>

                <!-- 20-State Audit History Timeline -->
                <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Status History Audit (BR-004)</h2>
                    <div class="space-y-3 text-xs max-h-80 overflow-y-auto pr-1">
                        @forelse($load->statusHistory as $history)
                            <div class="border-l-2 border-indigo-400 pl-3 py-1 space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900 capitalize">{{ str_replace('_', ' ', $history->to_status) }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $history->created_at->format('M d, H:i') }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    Actor: {{ $history->actor->name ?? 'System' }}
                                    @if($history->reason)
                                        &bull; "{{ $history->reason }}"
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-slate-400">No transition history logged.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Transition Modal (Alpine.js) -->
        <div x-show="transitionModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Execute Status Transition</h3>
                <p class="text-xs text-slate-500">
                    Advancing load <strong class="font-mono text-slate-800">{{ $load->load_number }}</strong> to:
                    <span class="font-bold text-indigo-600 capitalize" x-text="targetStatus.replace('_', ' ')"></span>
                </p>

                <form action="{{ route('loads.status', $load) }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="status" :value="targetStatus">

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Reason / Notes (Audited)</label>
                        <input type="text" name="reason" placeholder="e.g. Driver confirmed arrival at consignee" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="transitionModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm">
                            Confirm Transition
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Upload Document Modal -->
        <div x-show="uploadDocModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Upload Load Document (DOC-01)</h3>
                <form action="{{ route('documents.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="documentable_type" value="load">
                    <input type="hidden" name="documentable_id" value="{{ $load->id }}">

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Category *</label>
                        <select name="category" required class="w-full rounded-xl border-slate-300 text-sm">
                            <option value="rate_confirmation">Rate Confirmation</option>
                            <option value="bill_of_lading">Bill of Lading (BOL)</option>
                            <option value="proof_of_delivery">Proof of Delivery (POD)</option>
                            <option value="lumper_receipt">Lumper Receipt</option>
                            <option value="scale_ticket">Scale Ticket</option>
                            <option value="fuel_receipt">Fuel Receipt</option>
                            <option value="inspection_report">Inspection Report</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">File (PDF, PNG, JPG - max 15MB) *</label>
                        <input type="file" name="file" required class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="uploadDocModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm">Upload &amp; Save</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Stop Modal -->
        <div x-show="addStopModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <h3 class="text-base font-bold text-slate-900">Add Stop to Load</h3>
                <form action="{{ route('loads.stops.store', $load) }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="hidden" name="stop_sequence" value="{{ $load->stops->count() + 1 }}">

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Stop Type *</label>
                            <select name="stop_type" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="delivery">Delivery</option>
                                <option value="pickup">Pickup</option>
                                <option value="waypoint">Waypoint</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Facility Name *</label>
                            <input type="text" name="facility_name" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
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
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Postal Code *</label>
                            <input type="text" name="postal_code" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="addStopModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm">Add Stop</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
