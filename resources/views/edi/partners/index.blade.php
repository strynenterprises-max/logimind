<x-app-layout>
    <div class="space-y-6" x-data="{ partnerModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('edi.transactions.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; EDI Transaction Log</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">EDI Trading Partner Configuration (SCR-120)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Configure X12 EDI trading partners (ISA/GS identifiers, delimiters, auto 997 acknowledgments, auto 204 tender acceptance).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('edi.transactions.index') }}" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Transaction Log (SCR-121)
                </a>
                <button type="button" @click="partnerModal = true" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Configure New Partner
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Partners Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Configured EDI Trading Partners</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Partner Name</th>
                            <th class="px-6 py-4">Partner Code</th>
                            <th class="px-6 py-4">ISA Sender / Receiver</th>
                            <th class="px-6 py-4">GS Sender / Receiver</th>
                            <th class="px-6 py-4">Auto 997 Ack</th>
                            <th class="px-6 py-4">Auto Accept 204</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Inbound Webhook URL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($partners as $p)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-bold text-slate-900">
                                    {{ $p->partner_name }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs font-semibold text-indigo-600">
                                    {{ $p->partner_code }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-700">
                                    {{ $p->isa_sender_id ?? 'DEFAULT' }} &rarr; {{ $p->isa_receiver_id ?? 'LOGIMIND' }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-700">
                                    {{ $p->gs_sender_id ?? 'DEFAULT' }} &rarr; {{ $p->gs_receiver_id ?? 'LOGIMIND' }}
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    @if($p->auto_ack_997)
                                        <span class="text-emerald-700 font-semibold">&check; Enabled</span>
                                    @else
                                        <span class="text-slate-400">Manual</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    @if($p->auto_accept_204)
                                        <span class="text-indigo-700 font-semibold">&check; Auto-Booked</span>
                                    @else
                                        <span class="text-slate-500">Quoted Review</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $p->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                                        {{ $p->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right font-mono text-[11px] text-slate-500">
                                    <code>/edi/inbound/{{ $p->partner_code }}</code>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No EDI trading partners configured yet. Click above to add your first broker/shipper EDI profile.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($partners->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $partners->links() }}
                </div>
            @endif
        </div>

        <!-- Add Partner Modal -->
        <div x-show="partnerModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="partnerModal = false">
                <h3 class="text-base font-bold text-slate-900">Configure EDI Trading Partner (SCR-120)</h3>
                <form action="{{ route('edi.partners.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Partner Name *</label>
                            <input type="text" name="partner_name" required placeholder="e.g. C.H. Robinson" class="w-full rounded-xl border-slate-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Partner Code *</label>
                            <input type="text" name="partner_code" required placeholder="CH_ROBINSON" class="w-full rounded-xl border-slate-300 text-xs font-mono uppercase">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">ISA Sender ID</label>
                            <input type="text" name="isa_sender_id" placeholder="CHROBINSON" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">ISA Receiver ID</label>
                            <input type="text" name="isa_receiver_id" placeholder="LOGIMIND" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">GS Sender ID</label>
                            <input type="text" name="gs_sender_id" placeholder="CHROBINSON" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">GS Receiver ID</label>
                            <input type="text" name="gs_receiver_id" placeholder="LOGIMIND" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                            <select name="status" class="w-full rounded-xl border-slate-300 text-xs">
                                <option value="active" selected>Active</option>
                                <option value="testing">Testing (Pilot)</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="pt-5 space-y-1.5">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="auto_ack_997" value="1" checked class="rounded border-slate-300 text-indigo-600">
                                <span class="text-xs font-semibold text-slate-700">Auto-Ack with EDI 997</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="auto_accept_204" value="1" class="rounded border-slate-300 text-indigo-600">
                                <span class="text-xs font-semibold text-slate-700">Auto-Book EDI 204 Tenders</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="partnerModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Save Trading Partner</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
