<x-app-layout>
    <div class="space-y-6" x-data="settlementBuilder()">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('payroll.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Payroll Workbench</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Generate Driver Settlement (PRL-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Compile load earnings, mileage, and expense deductions into an audited settlement statement (BR-008).
                </p>
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
                <p class="font-semibold">Settlement Generation Blocked:</p>
                <ul class="list-disc list-inside mt-1 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('payroll.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Driver & Pay Period Selection -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Driver &amp; Pay Period (BR-008 Single Settlement Gate)</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Driver *</label>
                        <select name="driver_id" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select Driver...</option>
                            @foreach($drivers as $d)
                                <option value="{{ $d->id }}">
                                    {{ $d->full_name }} ({{ str_replace('_', ' ', $d->driver_type) }} - Pay: {{ $d->pay_type }} @ ${{ $d->pay_rate }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Pay Period Start Date *</label>
                        <input type="date" name="pay_period_start" value="{{ date('Y-m-d', strtotime('-7 days')) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Pay Period End Date *</label>
                        <input type="date" name="pay_period_end" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Optional Deductions Builder -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Payee Deductions &amp; Expenses</h2>
                        <p class="text-xs text-slate-500">Fuel card charges, cash advances, truck lease, insurance escrow.</p>
                    </div>
                    <button type="button" @click="addDeduction()" class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                        + Add Deduction Item
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(ded, index) in deductions" :key="index">
                        <div class="grid grid-cols-12 gap-2 items-center rounded-xl bg-slate-50/70 p-3 border border-slate-200">
                            <div class="col-span-3">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Deduction Type</label>
                                <select :name="`deductions[${index}][deduction_type]`" x-model="ded.deduction_type" class="w-full rounded-lg border-slate-300 text-xs">
                                    <option value="fuel_card">Fuel Card Advance</option>
                                    <option value="cash_advance">Cash Advance</option>
                                    <option value="insurance">Occupational Accident Insurance</option>
                                    <option value="truck_lease">Equipment / Truck Lease</option>
                                    <option value="maintenance">Shop Maintenance</option>
                                    <option value="escrow">Security Escrow Deposit</option>
                                    <option value="other">Other Deduction</option>
                                </select>
                            </div>
                            <div class="col-span-4">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Description</label>
                                <input type="text" :name="`deductions[${index}][description]`" x-model="ded.description" required class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Ref / Card #</label>
                                <input type="text" :name="`deductions[${index}][reference_number]`" x-model="ded.reference_number" placeholder="EFSC-8819" class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Amount ($)</label>
                                <input type="number" step="0.01" :name="`deductions[${index}][amount]`" x-model.number="ded.amount" required class="w-full rounded-lg border-slate-300 text-xs font-mono">
                            </div>
                            <div class="col-span-1 flex items-center justify-end pt-3">
                                <button type="button" @click="removeDeduction(index)" class="text-rose-600 hover:text-rose-800 text-xs font-bold">
                                    &times;
                                </button>
                            </div>
                        </div>
                    </template>

                    <div x-show="deductions.length === 0" class="py-4 text-center text-xs text-slate-400">
                        No manual deductions added. Click above to add fuel or lease charges.
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('payroll.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">
                    Generate Driver Settlement Statement (PRL-01)
                </button>
            </div>
        </form>
    </div>

    <script>
        function settlementBuilder() {
            return {
                deductions: [],
                addDeduction() {
                    this.deductions.push({
                        deduction_type: 'fuel_card',
                        description: 'Fleet Fuel Card Deduction',
                        reference_number: '',
                        amount: 150.00
                    });
                },
                removeDeduction(index) {
                    this.deductions.splice(index, 1);
                }
            };
        }
    </script>
</x-app-layout>
