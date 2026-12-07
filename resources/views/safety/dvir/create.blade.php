<x-app-layout>
    <div class="space-y-6" x-data="dvirBuilder()">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('safety.dvir.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to DVIR Registry</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Log Driver Vehicle Inspection Report (INS-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Record daily pre-trip or post-trip vehicle inspection. Critical defects automatically lock the unit Out of Service (BR-014).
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

        <form action="{{ route('safety.dvir.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Equipment & Inspection Type -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Vehicle &amp; Inspection Type</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Driver *</label>
                        <select name="driver_id" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select Driver...</option>
                            @foreach($drivers as $d)
                                <option value="{{ $d->id }}">{{ $d->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Tractor / Truck Unit</label>
                        <select name="truck_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">None (Trailer Only)</option>
                            @foreach($trucks as $trk)
                                <option value="{{ $trk->id }}">Unit #{{ $trk->unit_number }} ({{ $trk->make }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Trailer Unit</label>
                        <select name="trailer_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">None</option>
                            @foreach($trailers as $tlr)
                                <option value="{{ $tlr->id }}">Trailer #{{ $tlr->unit_number }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Inspection Type *</label>
                        <select name="inspection_type" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="pre_trip" selected>Pre-Trip Inspection</option>
                            <option value="post_trip">Post-Trip Inspection</option>
                            <option value="dot_roadside">DOT Roadside Inspection</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Odometer Reading (Miles)</label>
                        <input type="number" name="odometer_reading" placeholder="e.g. 154200" class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Inspection Location</label>
                        <input type="text" name="location" placeholder="e.g. Chicago Terminal Yard" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Defects Section (BR-014) -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Vehicle Defects &amp; Out of Service Violations</h2>
                        <p class="text-xs text-slate-500">Leave empty if vehicle condition is satisfactory with no defects.</p>
                    </div>
                    <button type="button" @click="addDefect()" class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                        + Add Defect / Violation
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(defect, index) in defects" :key="index">
                        <div class="grid grid-cols-12 gap-2 items-center rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <div class="col-span-3">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Component *</label>
                                <select :name="`defects[${index}][component]`" x-model="defect.component" class="w-full rounded-lg border-slate-300 text-xs">
                                    <option value="brakes">Brakes / Air System</option>
                                    <option value="tires">Tires / Wheels / Rims</option>
                                    <option value="lights">Lights / Reflectors</option>
                                    <option value="steering">Steering Mechanism</option>
                                    <option value="coupling">Coupling Devices / 5th Wheel</option>
                                    <option value="suspension">Suspension</option>
                                    <option value="windshield">Windshield / Wipers</option>
                                    <option value="engine">Engine / Fluid Leaks</option>
                                    <option value="exhaust">Exhaust System</option>
                                    <option value="other">Other Component</option>
                                </select>
                            </div>
                            <div class="col-span-3">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Severity * (BR-014)</label>
                                <select :name="`defects[${index}][severity]`" x-model="defect.severity" class="w-full rounded-lg border-slate-300 text-xs font-semibold">
                                    <option value="minor">Minor (Safe to Operate)</option>
                                    <option value="major">Major (Service Needed)</option>
                                    <option value="critical_out_of_service">Critical Out-of-Service (Locks Vehicle)</option>
                                </select>
                            </div>
                            <div class="col-span-5">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Defect Description *</label>
                                <input type="text" :name="`defects[${index}][description]`" x-model="defect.description" required placeholder="e.g. Left steer tire tread depth under 4/32 inch" class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-1 flex items-center justify-end pt-3">
                                <button type="button" @click="removeDefect(index)" class="text-rose-600 hover:text-rose-800 text-xs font-bold">&times;</button>
                            </div>
                        </div>
                    </template>

                    <div x-show="defects.length === 0" class="py-4 text-center text-xs text-slate-500 bg-emerald-50/50 rounded-xl border border-emerald-100 p-3">
                        &check; No defects added. Condition will be recorded as <strong class="text-emerald-700">Satisfactory</strong>.
                    </div>
                </div>

                <div class="pt-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Driver Certification Remarks</label>
                    <textarea name="remarks" rows="2" placeholder="Driver notes regarding vehicle roadworthiness..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('safety.dvir.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">
                    Submit DVIR (INS-01)
                </button>
            </div>
        </form>
    </div>

    <script>
        function dvirBuilder() {
            return {
                defects: [],
                addDefect() {
                    this.defects.push({
                        component: 'brakes',
                        severity: 'minor',
                        description: ''
                    });
                },
                removeDefect(index) {
                    this.defects.splice(index, 1);
                }
            };
        }
    </script>
</x-app-layout>
