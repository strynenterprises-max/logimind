<x-app-layout>
    <div class="space-y-6" x-data="{ testModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('safety.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Safety Command Center</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Driver Drug &amp; Alcohol Screening Register</h1>
                <p class="mt-1 text-sm text-slate-500">
                    DOT 49 CFR Part 40 compliance. Pre-employment, random, and post-accident drug &amp; alcohol screenings with Clearinghouse reporting.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <button type="button" @click="testModal = true" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Record Screening Result
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Drug Tests Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Driver Name</th>
                            <th class="px-6 py-4">Screening Type</th>
                            <th class="px-6 py-4">Test Date</th>
                            <th class="px-6 py-4">Lab / Clinic</th>
                            <th class="px-6 py-4">Result</th>
                            <th class="px-6 py-4">Clearinghouse</th>
                            <th class="px-6 py-4 text-right">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($drugTests as $test)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-medium text-slate-900">
                                    {{ $test->driver->full_name }}
                                    <span class="text-xs text-slate-400 block font-mono">CDL: {{ $test->driver->cdl_number ?? 'N/A' }}</span>
                                </td>
                                <td class="px-6 py-4 capitalize text-xs text-slate-700 font-semibold">
                                    {{ str_replace('_', ' ', $test->test_type) }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-700">
                                    {{ $test->test_date->format('M d, Y') }}
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-600">
                                    {{ $test->testing_lab_name ?? 'Certified Lab' }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $resultClass = match($test->result) {
                                            'negative' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            'positive', 'refusal' => 'bg-rose-100 text-rose-800 border-rose-200 font-bold',
                                            'dilute' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            default => 'bg-slate-100 text-slate-800 border-slate-200'
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize border {{ $resultClass }}">
                                        {{ $test->result }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    @if($test->clearinghouse_reported)
                                        <span class="text-emerald-700 font-semibold">&check; Reported</span>
                                    @else
                                        <span class="text-slate-400">Not required</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right text-xs text-slate-500 max-w-xs truncate">
                                    {{ $test->notes ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                    No drug &amp; alcohol screening tests recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($drugTests->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $drugTests->links() }}
                </div>
            @endif
        </div>

        <!-- Record Test Modal -->
        <div x-show="testModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="testModal = false">
                <h3 class="text-base font-bold text-slate-900">Record Drug &amp; Alcohol Screening</h3>
                <form action="{{ route('safety.drug_tests.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Driver *</label>
                        <select name="driver_id" required class="w-full rounded-xl border-slate-300 text-xs shadow-sm">
                            <option value="">Select Driver...</option>
                            @foreach($drivers as $d)
                                <option value="{{ $d->id }}">{{ $d->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Test Type *</label>
                            <select name="test_type" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="pre_employment">Pre-Employment</option>
                                <option value="random">Random Pool</option>
                                <option value="post_accident">Post-Accident</option>
                                <option value="reasonable_suspicion">Reasonable Suspicion</option>
                                <option value="return_to_duty">Return to Duty</option>
                                <option value="follow_up">Follow-Up</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Result *</label>
                            <select name="result" class="w-full rounded-xl border-slate-300 text-xs font-semibold">
                                <option value="negative">Negative (Passed)</option>
                                <option value="positive">Positive (Failed - Suspends Driver)</option>
                                <option value="refusal">Refusal to Test (Suspends Driver)</option>
                                <option value="dilute">Negative Dilute</option>
                                <option value="pending">Pending Lab MRO</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Test Date *</label>
                            <input type="date" name="test_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Testing Lab / Clinic</label>
                            <input type="text" name="testing_lab_name" placeholder="Quest Diagnostics" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="clearinghouse_reported" value="1" class="rounded border-slate-300 text-indigo-600">
                            <span class="text-xs font-semibold text-slate-700">Reported to FMCSA Clearinghouse</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">MRO / Lab Notes</label>
                        <textarea name="notes" rows="2" class="w-full rounded-xl border-slate-300 text-xs"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="testModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Save Result</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
