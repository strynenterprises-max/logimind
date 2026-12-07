<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Visual Automation Rule Engine (SCR-160)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Configure conditional triggers: <code>When [Event] And [Condition] Then [Action]</code> (e.g. auto-generate invoice on verified POD, auto-dispatch dedicated lane, auto-flag maintenance).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('admin.sso.index') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Enterprise SSO
                </a>
                <a href="{{ route('admin.automation.create') }}" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Build Automation Rule (AUT-01)
                </a>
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
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Configured Rules</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_rules'] }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">Domain workflow rules</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Active Triggers</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['active_rules'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Monitoring event stream</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Auto Executions</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($metrics['total_executions']) }}</dd>
                <div class="mt-1 text-xs text-slate-400">Autonomous actions executed</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Successful Logs</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ number_format($metrics['successful_logs']) }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Zero-touch executions</div>
            </div>
        </div>

        <!-- Rules Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Configured Automation Rules</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Rule Name</th>
                            <th class="px-6 py-4">Trigger Event</th>
                            <th class="px-6 py-4">Conditions</th>
                            <th class="px-6 py-4">Action Pipeline</th>
                            <th class="px-6 py-4">Executions</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($rules as $r)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.automation.show', $r) }}" class="font-bold text-slate-900 hover:text-indigo-600">
                                        {{ $r->name }}
                                    </a>
                                    @if($r->description)
                                        <p class="text-xs text-slate-400 max-w-xs truncate">{{ $r->description }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-mono font-bold text-indigo-700">
                                        {{ $r->trigger_event }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-600">
                                    @if(!empty($r->conditions))
                                        <span class="bg-amber-50 text-amber-800 px-2 py-0.5 rounded border border-amber-200">
                                            {{ count($r->conditions) }} Filter(s)
                                        </span>
                                    @else
                                        <span class="text-slate-400">Always Trigger</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs space-y-1">
                                    @foreach($r->actions as $act)
                                        <div class="font-mono font-semibold text-slate-800 flex items-center gap-1">
                                            &rarr; <span class="bg-indigo-50 text-indigo-800 px-1.5 py-0.5 rounded text-[11px]">{{ $act['action_type'] ?? '' }}</span>
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-6 py-4 font-mono text-xs font-bold text-slate-900">
                                    {{ number_format($r->execution_count) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $r->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                                        {{ $r->is_active ? 'Active' : 'Paused' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    <form action="{{ route('admin.automation.toggle', $r) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                            {{ $r->is_active ? 'Pause' : 'Activate' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.automation.show', $r) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-900">
                                        Logs &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                    No automation rules configured yet. Click above to build your first autonomous trigger.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($rules->hasPages())
                <div class="border-t border-slate-100 p-3">
                    {{ $rules->links() }}
                </div>
            @endif
        </div>

        <!-- Recent Execution Logs -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Recent Automation Engine Audit Logs</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-mono">
                    <thead class="bg-slate-50 font-bold text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Rule Name</th>
                            <th class="px-4 py-3">Trigger Event</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Duration</th>
                            <th class="px-4 py-3 text-right">Executed At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($recentLogs as $log)
                            <tr>
                                <td class="px-4 py-3 font-bold font-sans text-slate-900">{{ $log->rule->name ?? 'Deleted Rule' }}</td>
                                <td class="px-4 py-3 text-indigo-700">{{ $log->trigger_event }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $logClass = match($log->execution_status) {
                                            'success' => 'bg-emerald-100 text-emerald-800',
                                            'failed' => 'bg-rose-100 text-rose-800',
                                            default => 'bg-slate-100 text-slate-700'
                                        };
                                    @endphp
                                    <span class="inline-block px-2 py-0.5 rounded font-sans text-[11px] font-semibold {{ $logClass }}">
                                        {{ $log->execution_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $log->execution_time_ms ? $log->execution_time_ms.' ms' : '-' }}</td>
                                <td class="px-4 py-3 text-right text-slate-400 font-sans">{{ $log->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-400 font-sans">No automation executions recorded.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
