<x-app-layout>
    <div class="space-y-6" x-data="invoiceEditor()">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('invoices.show', $invoice) }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Invoice {{ $invoice->invoice_number }}</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Invoice Editor &amp; Accessorial Fee Calculator (SCR-061)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Adjust freight line items, add detention, layover, or lumper charges before manager approval (BR-007).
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

        <form action="{{ route('invoices.update', $invoice) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Terms & Customer Details -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Billing Terms</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Customer</label>
                        <input type="text" readonly value="{{ $invoice->customer->name }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-semibold text-slate-800 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Linked Freight Load</label>
                        <input type="text" readonly value="{{ $invoice->load->load_number }}" class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm font-mono text-slate-800 shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Payment Terms (Days) *</label>
                        <input type="number" name="payment_terms_days" value="{{ old('payment_terms_days', $invoice->payment_terms_days) }}" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Dynamic Line Items Table -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Invoice Line Items &amp; Accessorial Charges</h2>
                        <p class="text-xs text-slate-500">Calculate base linehaul freight, fuel surcharges, detention, and lumper fees.</p>
                    </div>
                    <button type="button" @click="addItem()" class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200 transition">
                        + Add Accessorial Item
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="grid grid-cols-12 gap-2 items-center rounded-xl bg-slate-50/70 p-3 border border-slate-200">
                            <div class="col-span-3">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Item Type</label>
                                <select :name="`items[${index}][item_type]`" x-model="item.item_type" class="w-full rounded-lg border-slate-300 text-xs">
                                    <option value="base_freight">Linehaul Freight</option>
                                    <option value="fuel_surcharge">Fuel Surcharge (FSC)</option>
                                    <option value="detention">Detention Time</option>
                                    <option value="layover">Layover Pay</option>
                                    <option value="lumper">Lumper Fee</option>
                                    <option value="stop_off">Stop-Off Fee</option>
                                    <option value="toll">Tolls / Scales</option>
                                    <option value="other">Other Charge</option>
                                </select>
                            </div>
                            <div class="col-span-4">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Description</label>
                                <input type="text" :name="`items[${index}][description]`" x-model="item.description" required class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Qty</label>
                                <input type="number" step="0.01" :name="`items[${index}][quantity]`" x-model.number="item.quantity" required class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Rate ($)</label>
                                <input type="number" step="0.01" :name="`items[${index}][rate]`" x-model.number="item.rate" required class="w-full rounded-lg border-slate-300 text-xs">
                            </div>
                            <div class="col-span-1 flex items-center justify-end pt-3">
                                <button type="button" x-show="items.length > 1" @click="removeItem(index)" class="text-rose-600 hover:text-rose-800 text-xs font-bold">
                                    &times;
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Grand Total Calculation -->
                <div class="flex justify-end pt-4 border-t border-slate-200">
                    <div class="w-64 space-y-2 text-right">
                        <div class="flex justify-between text-xs text-slate-600">
                            <span>Subtotal:</span>
                            <span class="font-mono font-bold" x-text="'$' + calculateTotal().toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between text-sm font-bold text-slate-900 bg-slate-50 p-2 rounded-xl border border-slate-200">
                            <span>Total Invoice Balance:</span>
                            <span class="font-mono text-emerald-600" x-text="'$' + calculateTotal().toFixed(2)"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('invoices.show', $invoice) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">Save Invoice Items</button>
            </div>
        </form>
    </div>

    <script>
        function invoiceEditor() {
            return {
                items: @json($invoice->items->map(fn($i) => [
                    'item_type' => $i->item_type,
                    'description' => $i->description,
                    'quantity' => (float)$i->quantity,
                    'rate' => (float)$i->rate,
                ])),
                calculateTotal() {
                    return this.items.reduce((sum, item) => sum + (Number(item.quantity || 0) * Number(item.rate || 0)), 0);
                },
                addItem() {
                    this.items.push({
                        item_type: 'detention',
                        description: 'Detention Fee',
                        quantity: 1.00,
                        rate: 75.00
                    });
                },
                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                }
            };
        }
    </script>
</x-app-layout>
