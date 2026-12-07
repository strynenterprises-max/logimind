<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('safety.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Safety Command Center</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Report Safety Incident (SAF-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Record collisions, roadside citations, chemical spills, and cargo theft with FMCSA DOT recordable classification.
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

        <form action="{{ route('safety.incidents.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Primary Incident Classification -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Incident Classification</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Incident Type *</label>
                        <select name="incident_type" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="collision" selected>Collision / Accident</option>
                            <option value="citation">Roadside Inspection Citation</option>
                            <option value="equipment_damage">Equipment Damage</option>
                            <option value="cargo_theft">Cargo Theft / Hijacking</option>
                            <option value="spill">Hazardous Spill / Leak</option>
                            <option value="injury">Personal Injury</option>
                            <option value="near_miss">Near Miss Event</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Severity *</label>
                        <select name="severity" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="low">Low (Minor Scratch / Defect)</option>
                            <option value="medium" selected>Medium (Tow Required / Citation)</option>
                            <option value="high">High (Major Damage / Injury)</option>
                            <option value="critical_dot_recordable">Critical (DOT Recordable - Fatality/Injury/Tow)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Date &amp; Time *</label>
                        <input type="datetime-local" name="incident_date" value="{{ date('Y-m-d\TH:i') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>

                    <div class="flex items-center pt-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_dot_recordable" value="1" class="rounded border-slate-300 text-rose-600">
                            <span class="text-xs font-bold text-rose-800">FMCSA DOT Recordable Collision</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Driver Involved</label>
                        <select name="driver_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">None / External</option>
                            @foreach($drivers as $drv)
                                <option value="{{ $drv->id }}">{{ $drv->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Tractor Unit</label>
                        <select name="truck_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">None</option>
                            @foreach($trucks as $trk)
                                <option value="{{ $trk->id }}">Unit #{{ $trk->unit_number }}</option>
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
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Active Load #</label>
                        <select name="load_id" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">None</option>
                            @foreach($loads as $ld)
                                <option value="{{ $ld->id }}">{{ $ld->load_number }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Location & Police Report -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Location &amp; Police Documentation</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Location / Highway / Milepost *</label>
                        <input type="text" name="location" required placeholder="e.g. I-80 Eastbound Milepost 142" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">City</label>
                        <input type="text" name="city" placeholder="e.g. Joliet" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">State</label>
                        <input type="text" name="state" placeholder="IL" maxlength="2" class="w-full rounded-xl border-slate-300 text-sm shadow-sm uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Police Report #</label>
                        <input type="text" name="police_report_number" placeholder="ISP-2026-99221" class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Issuing Police Agency</label>
                        <input type="text" name="issuing_agency" placeholder="e.g. Illinois State Police District 5" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Estimated Claim / Damage Cost ($)</label>
                        <input type="number" step="0.01" name="claim_cost_estimate" value="0.00" class="w-full rounded-xl border-slate-300 text-sm shadow-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Preventability Determination</label>
                        <select name="is_preventable" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                            <option value="">Under Investigation</option>
                            <option value="1">Preventable</option>
                            <option value="0">Non-Preventable</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Incident Narrative / Factual Description *</label>
                        <textarea name="description" rows="3" required placeholder="Provide clear facts of occurrence, weather conditions, vehicles involved..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Corrective Action Plan / Driver Coaching</label>
                        <textarea name="action_plan" rows="3" placeholder="Post-accident drug screening, defensive driving retraining..." class="w-full rounded-xl border-slate-300 text-sm shadow-sm"></textarea>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('safety.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-rose-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-rose-500 shadow-sm">
                    Submit Incident Report (SAF-01)
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
