<x-app-layout>
    <div class="space-y-6" x-data="ruleBuilder()">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('admin.automation.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Automation Rules</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Visual Automation Rule Builder (SCR-160)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Construct autonomous event pipelines: <code>When [Event] And [Condition] Then [Action]</code>.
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

        <form action="{{ route('admin.automation.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Step 1: Rule Name & Description -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">1. Rule Definition</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Rule Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Auto-Invoice Delivered Loads with Verified POD" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Description / Business Purpose</label>
                        <input type="text" name="description" value="{{ old('description') }}" placeholder="Accelerates cash flow by billing immediately upon delivery signoff" class="w-full rounded-xl border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
            </div>

            <!-- Step 2: Trigger Event -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">2. When This Event Occurs (Trigger)</h2>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Domain Event *</label>
                    <select name="trigger_event" required class="w-full rounded-xl border-slate-300 text-sm font-mono font-semibold shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="document.pod_verified" selected>document.pod_verified - Proof of Delivery Verified</option>
                        <option value="load.status_changed">load.status_changed - Freight Load Transitioned</option>
                        <option value="dispatch.exception_logged">dispatch.exception_logged - En-route Transit Disruption / Delay</option>
                        <option value="dispatch.assigned">dispatch.assigned - Asset Assigned to Load</option>
                        <option value="invoice.approved">invoice.approved - Billing Invoice Signed Off</option>
                        <option value="payment.received">payment.received - Customer Remittance Ingested</option>
                        <option value="maintenance.overdue">maintenance.overdue - PM Mileage Interval Exceeded</option>
                    </select>
                </div>
            </div>

            <!-- Step 3: Conditional Filters -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">3. And These Conditions Match (Filters)</h2>
                        <p class="text-xs text-slate-500">Leave empty to execute unconditionally on every event.</p>
                    </div>
                    <button type="button" @click="addCondition()" class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                        + Add Filter Condition
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(cond, index) in conditions" :key="index">
                        <div class="grid grid-cols-12 gap-2 items-center rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <div class="col-span-4">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Payload Field</label>
                                <input type="text" :name="`conditions[${index}][field]`" x-model="cond.field" required placeholder="e.g. status" class="w-full rounded-lg border-slate-300 text-xs font-mono">
                            </div>
                            <div class="col-span-3">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Operator</label>
                                <select :name="`conditions[${index}][operator]`" x-model="cond.operator" class="w-full rounded-lg border-slate-300 text-xs font-mono font-semibold">
                                    <option value="=">=</option>
                                    <option value="!=">!=</option>
                                    <option value=">">&gt;</option>
                                    <option value=">=">&gt;=</option>
                                    <option value="<">&lt;</option>
                                    <option value="<=">&lt;=</option>
                                    <option value="contains">contains</option>
                                </select>
                            </div>
                            <div class="col-span-4">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Expected Value</label>
                                <input type="text" :name="`conditions[${index}][value]`" x-model="cond.value" required placeholder="e.g. delivered" class="w-full rounded-lg border-slate-300 text-xs font-mono">
                            </div>
                            <div class="col-span-1 flex items-center justify-end pt-3">
                                <button type="button" @click="removeCondition(index)" class="text-rose-600 hover:text-rose-800 text-xs font-bold">&times;</button>
                            </div>
                        </div>
                    </template>

                    <div x-show="conditions.length === 0" class="py-3 text-center text-xs text-slate-400 bg-slate-50 rounded-xl border border-slate-200">
                        No conditional filters added. This rule will trigger on every occurrence of the event.
                    </div>
                </div>
            </div>

            <!-- Step 4: Autonomous Action Pipeline -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">4. Then Execute These Actions (Pipeline)</h2>
                        <p class="text-xs text-slate-500">Autonomous business actions performed in atomic sequence.</p>
                    </div>
                    <button type="button" @click="addAction()" class="rounded-xl bg-indigo-50 border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                        + Add Action Step
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(action, index) in actions" :key="index">
                        <div class="grid grid-cols-12 gap-2 items-center rounded-xl bg-slate-50 p-3 border border-slate-200">
                            <div class="col-span-11">
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Action Type *</label>
                                <select :name="`actions[${index}][action_type]`" x-model="action.action_type" class="w-full rounded-lg border-slate-300 text-xs font-semibold">
                                    <option value="auto_generate_invoice">Auto-Generate Freight Invoice (INV-01 / BR-006)</option>
                                    <option value="send_webhook">Dispatch Outbound Signed Webhook</option>
                                    <option value="update_load_status">Advance Load State Machine (BR-004)</option>
                                    <option value="flag_equipment_maintenance">Flag Tractor In-Maintenance (BR-014)</option>
                                </select>
                            </div>
                            <div class="col-span-1 flex items-center justify-end pt-3">
                                <button type="button" x-show="actions.length > 1" @click="removeAction(index)" class="text-rose-600 hover:text-rose-800 text-xs font-bold">&times;</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('admin.automation.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">
                    Save Automation Rule (AUT-01)
                </button>
            </div>
        </form>
    </div>

    <script>
        function ruleBuilder() {
            return {
                conditions: [
                    { field: 'status', operator: '=', value: 'delivered' }
                ],
                actions: [
                    { action_type: 'auto_generate_invoice', payload: {} }
                ],
                addCondition() {
                    this.conditions.push({ field: '', operator: '=', value: '' });
                },
                removeCondition(index) {
                    this.conditions.splice(index, 1);
                },
                addAction() {
                    this.actions.push({ action_type: 'send_webhook', payload: {} });
                },
                removeAction(index) {
                    if (this.actions.length > 1) {
                        this.actions.splice(index, 1);
                    }
                }
            };
        }
    </script>
</x-app-layout>
