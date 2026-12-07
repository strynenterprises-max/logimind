<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('integrations.webhooks.index') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to Webhooks</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">ELD &amp; Telematics Provider Integrations (INT-01)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Connect Samsara, Motive (KeepTruckin), or Geotab for automated GPS ping ingestion, hours-of-service (HOS) logs, and odometer sync.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('dispatch.map') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Fleet Tracking Map (SCR-052)
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Provider Connection Cards -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            @php
                $supportedProviders = [
                    'samsara' => [
                        'name' => 'Samsara Cloud Telematics',
                        'desc' => 'High-frequency GPS tracking, engine diagnostics, and HOS logs.',
                        'badge' => 'Samsara API v2',
                    ],
                    'motive' => [
                        'name' => 'Motive (KeepTruckin)',
                        'desc' => 'Live vehicle telematics, driver duty status, and DVIR defect synchronization.',
                        'badge' => 'Motive Fleet v1',
                    ],
                    'geotab' => [
                        'name' => 'Geotab MyGeotab Gateway',
                        'desc' => 'Fleet asset tracking, engine fault codes, and trip breadcrumb feeds.',
                        'badge' => 'Geotab Connect',
                    ],
                ];
            @endphp

            @foreach($supportedProviders as $slug => $info)
                @php
                    $existing = $integrations->firstWhere('provider', $slug);
                @endphp
                <div class="rounded-2xl bg-white p-6 shadow-sm border {{ $existing && $existing->isActive() ? 'border-emerald-300 ring-1 ring-emerald-400' : 'border-slate-200' }} flex flex-col justify-between space-y-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold font-mono text-slate-700">
                                {{ $info['badge'] }}
                            </span>
                            @if($existing && $existing->isActive())
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                    &check; Connected
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                    Not Configured
                                </span>
                            @endif
                        </div>

                        <h2 class="text-base font-bold text-slate-900">{{ $info['name'] }}</h2>
                        <p class="text-xs text-slate-500">{{ $info['desc'] }}</p>

                        <div class="pt-2 text-xs text-slate-600 space-y-1">
                            <div>Webhook Intake URL (INT-01):</div>
                            <code class="block bg-slate-50 p-2 rounded-lg text-[11px] font-mono text-indigo-700 select-all border border-slate-200">
                                {{ url('/webhooks/eld/' . $slug) }}
                            </code>
                            @if($existing && $existing->last_synced_at)
                                <div class="text-[10px] text-slate-400 pt-1">
                                    Last Synced: {{ $existing->last_synced_at->diffForHumans() }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Config Form -->
                    <form action="{{ route('integrations.eld.store') }}" method="POST" class="space-y-3 pt-3 border-t border-slate-100">
                        @csrf
                        <input type="hidden" name="provider" value="{{ $slug }}">

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-0.5">API / Bearer Token *</label>
                            <input type="password" name="api_key" required placeholder="Paste ELD API Token..." value="{{ $existing ? '••••••••••••••••' : '' }}" class="w-full rounded-lg border-slate-300 text-xs font-mono">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-0.5">Webhook Signing Secret</label>
                            <input type="text" name="webhook_secret" placeholder="Optional HMAC Secret" value="{{ $existing ? $existing->webhook_secret : '' }}" class="w-full rounded-lg border-slate-300 text-xs font-mono">
                        </div>

                        <div>
                            <select name="status" class="w-full rounded-lg border-slate-300 text-xs font-semibold">
                                <option value="active" {{ $existing && $existing->status === 'active' ? 'selected' : '' }}>Active Connection</option>
                                <option value="inactive" {{ $existing && $existing->status === 'inactive' ? 'selected' : '' }}>Disabled</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-slate-900 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition">
                            Save {{ $info['name'] }} Connection
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
