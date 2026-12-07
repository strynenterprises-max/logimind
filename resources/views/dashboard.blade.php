<x-app-layout title="Operations">
    @php
        $volumeMax = max(1, (int) collect($dashboard['volume'])->max('count'));
        $attentionOpen = collect($dashboard['attention'])->first(fn ($item) => $item['count'] > 0);
    @endphp

    <div class="space-y-8" x-data="{
        clock: '',
        tick() {
            this.clock = new Date().toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        }
    }" x-init="tick(); setInterval(() => tick(), 30000)">
        <div class="flex flex-col gap-6 xl:flex-row xl:items-end xl:justify-between">
            <div class="min-w-0">
                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-muted">
                    {{ $dashboard['workspace']['name'] }}
                    <span class="mx-2 text-line">/</span>
                    {{ $dashboard['operator']['role'] }}
                </p>
                <h1 class="mt-2 font-serif text-[2.15rem] leading-tight tracking-tight text-ink sm:text-[2.5rem]">
                    {{ $dashboard['greeting'] }}, {{ $dashboard['operator']['first_name'] }}.
                </h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted">
                    Network position as of
                    <span class="text-ink">{{ $dashboard['as_of']->timezone(config('app.timezone'))->format('l, F j') }}</span>
                    <span class="text-line">·</span>
                    <span class="tabular text-ink" x-text="clock || '{{ $dashboard['as_of']->format('g:i A') }}'"></span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @canPermission('loads.load.create')
                    <a href="{{ route('loads.create') }}" class="inline-flex items-center gap-2 rounded-md bg-ink px-3.5 py-2 text-[13px] font-medium text-surface transition hover:bg-stone-800">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        New load
                    </a>
                @endcanPermission
                @canPermission('dispatch.board.view')
                    <a href="{{ route('dispatch.board') }}" class="inline-flex items-center gap-2 rounded-md border border-line bg-surface px-3.5 py-2 text-[13px] font-medium text-ink transition hover:border-stone-400">
                        Dispatch board
                    </a>
                @endcanPermission
                @canPermission('tracking.location.view')
                    <a href="{{ route('dispatch.map') }}" class="inline-flex items-center gap-2 rounded-md border border-line bg-surface px-3.5 py-2 text-[13px] font-medium text-ink transition hover:border-stone-400">
                        Live map
                    </a>
                @endcanPermission
            </div>
        </div>

        <section class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-2 xl:grid-cols-4">
            @foreach($dashboard['kpis'] as $kpi)
                <article class="bg-surface px-5 py-5">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[11px] font-medium uppercase tracking-[0.16em] text-muted">{{ $kpi['label'] }}</p>
                        @if($kpi['tone'] === 'attention')
                            <span class="mt-0.5 h-1.5 w-1.5 rounded-full bg-umber"></span>
                        @endif
                    </div>
                    @if($kpi['href'])
                        <a href="{{ $kpi['href'] }}" class="mt-3 block font-serif text-[2rem] leading-none tracking-tight text-ink tabular transition hover:opacity-70">
                            {{ $kpi['display'] }}
                        </a>
                    @else
                        <p class="mt-3 font-serif text-[2rem] leading-none tracking-tight text-ink tabular">{{ $kpi['display'] }}</p>
                    @endif
                    <p class="mt-2.5 text-xs leading-5 text-muted">{{ $kpi['hint'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="rounded-lg border border-line bg-surface px-5 py-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-[11px] font-medium uppercase tracking-[0.16em] text-muted">Tenders this week</p>
                    <p class="mt-1 text-sm text-ink">Loads created in the last seven days</p>
                </div>
                <div class="flex items-end gap-2">
                    @foreach($dashboard['volume'] as $day)
                        <div class="flex w-8 flex-col items-center gap-1.5">
                            <span class="text-[10px] tabular text-muted">{{ $day['count'] }}</span>
                            <div class="flex h-12 w-full items-end rounded-sm bg-canvas">
                                <div class="w-full rounded-sm bg-ink/80" style="height: {{ max(6, (int) round(($day['count'] / $volumeMax) * 100)) }}%"></div>
                            </div>
                            <span class="text-[10px] uppercase tracking-wider text-muted">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <section class="space-y-6 xl:col-span-8">
                <div class="overflow-hidden rounded-lg border border-line bg-surface">
                    <div class="flex items-end justify-between gap-4 border-b border-line px-5 py-4">
                        <div>
                            <h2 class="text-sm font-semibold tracking-tight text-ink">Lifecycle</h2>
                            <p class="mt-0.5 text-xs text-muted">Active book, grouped by operating stage</p>
                        </div>
                        @canPermission('loads.load.view')
                            <a href="{{ route('loads.index') }}" class="text-xs font-medium text-ink underline decoration-line underline-offset-4 hover:decoration-ink">Load board</a>
                        @endcanPermission
                    </div>
                    <div class="grid grid-cols-2 gap-px bg-line lg:grid-cols-5">
                        @foreach($dashboard['pipeline'] as $stage)
                            <div class="bg-surface px-4 py-4">
                                <p class="text-[11px] font-medium uppercase tracking-[0.14em] text-muted">{{ $stage['label'] }}</p>
                                <p class="mt-2 font-serif text-2xl tabular tracking-tight text-ink">{{ $stage['count'] }}</p>
                                <div class="mt-3 h-1 w-full overflow-hidden rounded-full bg-canvas">
                                    <div class="h-full bg-ink {{ $stage['key'] === 'exception' ? 'opacity-50' : 'opacity-80' }}" style="width: {{ $stage['share'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-hidden rounded-lg border border-line bg-surface">
                    <div class="flex items-end justify-between gap-4 border-b border-line px-5 py-4">
                        <div>
                            <h2 class="text-sm font-semibold tracking-tight text-ink">Live board</h2>
                            <p class="mt-0.5 text-xs text-muted">Most recently updated active freight</p>
                        </div>
                    </div>

                    @if(count($dashboard['live_loads']) === 0)
                        <div class="px-5 py-16 text-center">
                            <p class="font-serif text-lg text-ink">No active loads</p>
                            <p class="mt-1 text-sm text-muted">New tenders will appear here as soon as they are booked.</p>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b border-line text-left text-[11px] font-medium uppercase tracking-[0.14em] text-muted">
                                        <th class="px-5 py-3 font-medium">Load</th>
                                        <th class="px-5 py-3 font-medium">Lane</th>
                                        <th class="px-5 py-3 font-medium">Customer</th>
                                        <th class="px-5 py-3 font-medium">Status</th>
                                        <th class="px-5 py-3 text-right font-medium">Rate</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach($dashboard['live_loads'] as $load)
                                        <tr class="transition hover:bg-canvas/70">
                                            <td class="px-5 py-3.5">
                                                <a href="{{ $load['href'] }}" class="font-medium tabular text-ink hover:underline">{{ $load['number'] }}</a>
                                                @if($load['driver'])
                                                    <p class="mt-0.5 text-xs text-muted">{{ $load['driver'] }}</p>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3.5 text-ink">
                                                <span>{{ $load['origin'] }}</span>
                                                <span class="mx-1.5 text-muted">→</span>
                                                <span>{{ $load['destination'] }}</span>
                                            </td>
                                            <td class="px-5 py-3.5 text-muted">{{ $load['customer'] }}</td>
                                            <td class="px-5 py-3.5">
                                                <span class="inline-flex items-center gap-2 text-ink">
                                                    <span class="h-1.5 w-1.5 rounded-full {{ $load['tone'] === 'attention' ? 'bg-umber' : 'bg-ink/70' }}"></span>
                                                    {{ $load['status'] }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-3.5 text-right tabular text-ink">{{ $load['rate'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </section>

            <aside class="space-y-6 xl:col-span-4">
                <div class="overflow-hidden rounded-lg border border-line bg-surface">
                    <div class="border-b border-line px-5 py-4">
                        <h2 class="text-sm font-semibold tracking-tight text-ink">Attention</h2>
                        <p class="mt-0.5 text-xs text-muted">
                            {{ $attentionOpen ? 'Items that should not wait until Monday.' : 'Nothing requires action right now.' }}
                        </p>
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach($dashboard['attention'] as $item)
                            <li>
                                <a href="{{ $item['href'] }}" class="flex items-start justify-between gap-4 px-5 py-3.5 transition hover:bg-canvas/70">
                                    <div class="min-w-0">
                                        <p class="text-sm text-ink">{{ $item['label'] }}</p>
                                        <p class="mt-0.5 text-xs text-muted">{{ $item['detail'] }}</p>
                                    </div>
                                    <span class="tabular text-sm font-medium {{ $item['count'] > 0 ? 'text-ink' : 'text-muted' }}">{{ $item['count'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="overflow-hidden rounded-lg border border-line bg-surface">
                    <div class="flex items-end justify-between border-b border-line px-5 py-4">
                        <div>
                            <h2 class="text-sm font-semibold tracking-tight text-ink">Exceptions</h2>
                            <p class="mt-0.5 text-xs text-muted">Open transit issues</p>
                        </div>
                        @canPermission('dispatch.board.view')
                            <a href="{{ route('dispatch.exceptions.index') }}" class="text-xs font-medium text-ink underline decoration-line underline-offset-4 hover:decoration-ink">All</a>
                        @endcanPermission
                    </div>

                    @if(count($dashboard['exceptions']) === 0)
                        <div class="px-5 py-10">
                            <p class="text-sm text-ink">Clear network</p>
                            <p class="mt-1 text-xs leading-5 text-muted">No open delays, breakdowns, or missed appointments.</p>
                        </div>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach($dashboard['exceptions'] as $exception)
                                <li>
                                    <a href="{{ $exception['href'] }}" class="block px-5 py-3.5 transition hover:bg-canvas/70">
                                        <div class="flex items-center justify-between gap-3">
                                            <p class="text-sm font-medium text-ink">{{ $exception['load_number'] ?? $exception['type'] }}</p>
                                            <p class="text-[11px] text-muted">{{ $exception['when'] }}</p>
                                        </div>
                                        <p class="mt-1 text-xs text-muted">{{ $exception['type'] }}@if($exception['delay']) · {{ $exception['delay'] }}@endif</p>
                                        <p class="mt-1 text-xs leading-5 text-ink/80">{{ $exception['description'] }}</p>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </aside>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <section class="overflow-hidden rounded-lg border border-line bg-surface xl:col-span-5">
                <div class="flex items-end justify-between border-b border-line px-5 py-4">
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-ink">Fleet</h2>
                        <p class="mt-0.5 text-xs text-muted">Asset position and shop load</p>
                    </div>
                    @canPermission('fleet.truck.view')
                        <a href="{{ route('fleet.index') }}" class="text-xs font-medium text-ink underline decoration-line underline-offset-4 hover:decoration-ink">Assets</a>
                    @endcanPermission
                </div>
                <div class="grid grid-cols-2 gap-px bg-line">
                    <div class="bg-surface px-5 py-5">
                        <p class="text-[11px] font-medium uppercase tracking-[0.14em] text-muted">Utilization</p>
                        <p class="mt-2 font-serif text-3xl tabular tracking-tight text-ink">{{ $dashboard['fleet']['utilization_pct'] }}%</p>
                        <p class="mt-1 text-xs text-muted">{{ $dashboard['fleet']['trucks_working'] }} of {{ $dashboard['fleet']['trucks_total'] }} trucks working</p>
                    </div>
                    <div class="bg-surface px-5 py-5">
                        <p class="text-[11px] font-medium uppercase tracking-[0.14em] text-muted">Available</p>
                        <p class="mt-2 font-serif text-3xl tabular tracking-tight text-ink">{{ $dashboard['fleet']['trucks_available'] }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $dashboard['fleet']['drivers_active'] }} active drivers</p>
                    </div>
                </div>
                <div class="space-y-3 px-5 py-4">
                    @forelse($dashboard['fleet']['status_mix'] as $mix)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs">
                                <span class="text-muted">{{ $mix['status'] }}</span>
                                <span class="tabular text-ink">{{ $mix['count'] }}</span>
                            </div>
                            <div class="h-1 overflow-hidden rounded-full bg-canvas">
                                <div class="h-full bg-ink/75" style="width: {{ $mix['share'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-muted">No fleet assets on file.</p>
                    @endforelse
                </div>
            </section>

            <section class="overflow-hidden rounded-lg border border-line bg-surface xl:col-span-7">
                <div class="flex items-end justify-between border-b border-line px-5 py-4">
                    <div>
                        <h2 class="text-sm font-semibold tracking-tight text-ink">Activity</h2>
                        <p class="mt-0.5 text-xs text-muted">Recent security and domain events</p>
                    </div>
                    @canPermission('audit.log.view')
                        <a href="{{ route('settings.audit_logs') }}" class="text-xs font-medium text-ink underline decoration-line underline-offset-4 hover:decoration-ink">Audit trail</a>
                    @endcanPermission
                </div>
                @if(count($dashboard['activity']) === 0)
                    <div class="px-5 py-12 text-center">
                        <p class="text-sm text-muted">No audit events recorded yet.</p>
                    </div>
                @else
                    <ul class="divide-y divide-line">
                        @foreach($dashboard['activity'] as $event)
                            <li class="flex items-start justify-between gap-4 px-5 py-3.5">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full {{ $event['is_alert'] ? 'bg-umber' : 'bg-ink/40' }}"></span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm text-ink">{{ $event['action'] }}</p>
                                        <p class="mt-0.5 text-xs text-muted">{{ $event['actor'] }}@if($event['ip']) · {{ $event['ip'] }}@endif</p>
                                    </div>
                                </div>
                                <p class="shrink-0 text-[11px] text-muted">{{ $event['when'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
