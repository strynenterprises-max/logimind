<x-app-layout>
    <div class="space-y-6">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('invoices.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Invoices</a>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Generate Customer Invoice (INV-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Create billing invoice from delivered freight with verified POD (BR-005, BR-006).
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

        <form action="{{ route('invoices.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Select Delivered Freight Load</h2>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Delivered Load *</label>
                    <select name="load_id" required class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Choose Load Ready to Invoice...</option>
                        @foreach($eligibleLoads as $load)
                            <option value="{{ $load->id }}">
                                {{ $load->load_number }} &bull; {{ $load->customer->name }} &bull; Total Rate: ${{ number_format($load->total_rate, 2) }} &bull; Status: {{ $load->status }} (POD: {{ $load->is_pod_verified ? 'Verified' : 'Pending/Exempt' }})
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 mt-1.5">
                        Line items (linehaul, fuel surcharge, detention, lumper) will be automatically imported from the load's agreed rate terms.
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('invoices.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 shadow-sm">
                    Generate Draft Invoice (INV-01)
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
