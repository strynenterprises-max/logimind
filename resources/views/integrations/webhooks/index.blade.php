<x-app-layout>
    <div class="space-y-6" x-data="{ endpointModal: false }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Outbound Webhooks &amp; Event Delivery Engine</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Real-time cryptographically signed HTTP webhooks (HMAC-SHA256) for shipper TMS, broker platforms, and third-party systems (BR-015).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('integrations.eld.index') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    ELD Telematics (Samsara / Motive)
                </a>
                <button type="button" @click="endpointModal = true" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Register Webhook Endpoint
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Registered Endpoints</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_endpoints'] }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">Active target listeners</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Active Webhooks</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['active_endpoints'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Subscribed to TMS events</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Event Deliveries</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_deliveries'] }}</dd>
                <div class="mt-1 text-xs text-slate-400">Signed event transmissions</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Failed Deliveries</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-rose-600">{{ $metrics['failed_deliveries'] }}</dd>
                <div class="mt-1 text-xs text-rose-600 font-medium">Queued for retry</div>
            </div>
        </div>

        <!-- Endpoints Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Active Webhook Listeners</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Endpoint Name</th>
                            <th class="px-6 py-4">Destination URL</th>
                            <th class="px-6 py-4">Subscribed Events</th>
                            <th class="px-6 py-4">Signing Secret</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($endpoints as $ep)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-bold text-slate-900">
                                    {{ $ep->name }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-700 max-w-xs truncate">
                                    {{ $ep->url }}
                                </td>
                                <td class="px-6 py-4 text-xs space-x-1">
                                    @foreach($ep->events as $evt)
                                        <span class="inline-block bg-slate-100 px-2 py-0.5 rounded text-slate-700 font-mono text-[11px]">
                                            {{ $evt }}
                                        </span>
                                    @endforeach
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-400">
                                    {{ substr($ep->secret_hash, 0, 10) }}••••••••
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $ep->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                                        {{ $ep->is_active ? 'Active' : 'Disabled' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <form action="{{ route('integrations.webhooks.test', $ep) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded bg-slate-100 border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                            Test Ping
                                        </button>
                                    </form>
                                    <form action="{{ route('integrations.webhooks.destroy', $ep) }}" method="POST" class="inline" onsubmit="return confirm('Delete this webhook endpoint?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                                    No outbound webhook endpoints registered. Click above to configure an automated HTTP event receiver.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Deliveries Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Recent Webhook Event Deliveries (BR-015 Audited)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Event ID</th>
                            <th class="px-6 py-4">Event Type</th>
                            <th class="px-6 py-4">Target Endpoint</th>
                            <th class="px-6 py-4">HTTP Status</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Delivered At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($deliveries as $del)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono text-xs text-slate-800 font-bold">
                                    {{ substr($del->event_id, 0, 13) }}...
                                </td>
                                <td class="px-6 py-4 font-mono text-xs font-semibold text-indigo-600">
                                    {{ $del->event_type }}
                                </td>
                                <td class="px-6 py-4 text-xs font-medium text-slate-900">
                                    {{ $del->endpoint->name ?? 'Unknown' }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs">
                                    @if($del->response_status >= 200 && $del->response_status < 300)
                                        <span class="text-emerald-600 font-bold">{{ $del->response_status }} OK</span>
                                    @elseif($del->response_status)
                                        <span class="text-rose-600 font-bold">{{ $del->response_status }} Error</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $del->status === 'delivered' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $del->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right text-xs text-slate-500">
                                    {{ $del->created_at->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-400">
                                    No webhook event deliveries logged yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($deliveries->hasPages())
                <div class="border-t border-slate-200 p-4">
                    {{ $deliveries->links() }}
                </div>
            @endif
        </div>

        <!-- Add Endpoint Modal -->
        <div x-show="endpointModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="endpointModal = false">
                <h3 class="text-base font-bold text-slate-900">Register Outbound Webhook Endpoint</h3>
                <form action="{{ route('integrations.webhooks.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Endpoint Name *</label>
                        <input type="text" name="name" required placeholder="e.g. Acme Shipper Production ERP" class="w-full rounded-xl border-slate-300 text-xs">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Destination URL (HTTPS) *</label>
                        <input type="url" name="url" required placeholder="https://api.acme.com/webhooks/freight" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Subscribed Events *</label>
                        <div class="grid grid-cols-2 gap-1.5 text-xs text-slate-700 pt-1">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="events[]" value="load.created" checked class="rounded border-slate-300 text-indigo-600">
                                <span>load.created</span>
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="events[]" value="load.dispatched" checked class="rounded border-slate-300 text-indigo-600">
                                <span>load.dispatched</span>
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="events[]" value="load.delivered" checked class="rounded border-slate-300 text-indigo-600">
                                <span>load.delivered</span>
                            </label>
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="events[]" value="invoice.created" checked class="rounded border-slate-300 text-indigo-600">
                                <span>invoice.created</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="endpointModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Save Endpoint</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
