<x-app-layout>
    <div class="space-y-6">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <a href="{{ route('admin.automation.index') }}" class="text-indigo-600 hover:underline">&larr; Automation Rules</a>
                    <span>/</span>
                    <span class="font-bold text-slate-800">{{ $rule->name }}</span>
                </div>
                <div class="flex items-center gap-3 mt-1">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $rule->name }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $rule->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-800' }}">
                        {{ $rule->is_active ? 'Active' : 'Paused' }}
                    </span>
                </div>
            </div>

            <div class="mt-4 sm:mt-0 flex gap-2">
                <form action="{{ route('admin.automation.test', $rule) }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        &circlearrowright; Test Trigger Evaluation
                    </button>
                </form>
                <form action="{{ route('admin.automation.toggle', $rule) }}" method="POST">
                    @csrf
                    <button type="submit" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        {{ $rule->is_active ? 'Pause Rule' : 'Activate Rule' }}
                    </button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left Col: Rule Config -->
            <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200 space-y-4">
                <h2 class="text-base font-semibold text-slate-900">Rule Logic</h2>
                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-slate-500 block mb-0.5">Trigger Event:</span>
                        <span class="font-mono font-bold text-indigo-700 bg-slate-50 p-1.5 rounded-lg border border-slate-200 block">{{ $rule->trigger_event }}</span>
                    </div>

                    <div>
                        <span class="text-slate-500 block mb-0.5">Filter Conditions:</span>
                        @if(!empty($rule->conditions))
                            <div class="space-y-1">
                                @foreach($rule->conditions as $cond)
                                    <div class="font-mono bg-slate-50 p-1.5 rounded-lg border border-slate-200">
                                        <code>{{ $cond['field'] }} {{ $cond['operator'] }} "{{ $cond['value'] }}"</code>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <span class="text-slate-400 italic">None (Triggers unconditionally)</span>
                        @endif
                    </div>

                    <div>
                        <span class="text-slate-500 block mb-0.5">Actions Pipeline:</span>
                        <div class="space-y-1 font-mono">
                            @foreach($rule->actions as $act)
                                <div class="bg-indigo-50 text-indigo-800 p-1.5 rounded-lg border border-indigo-200 font-bold">
                                    &rarr; {{ $act['action_type'] }}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex justify-between text-slate-500">
                        <span>Total Executions:</span>
                        <span class="font-bold text-slate-900 font-mono">{{ number_format($rule->execution_count) }}</span>
                    </div>
                </div>
            </div>

            <!-- Right 2 Cols: Execution Logs -->
            <div class="lg:col-span-2 rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Execution Log History</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-xs font-mono">
                        <thead class="bg-slate-50 font-bold text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Event</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Duration</th>
                                <th class="px-4 py-3 text-right">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($logs as $log)
                                <tr>
                                    <td class="px-4 py-3 text-slate-800">{{ $log->trigger_event }}</td>
                                    <td class="px-4 py-3">
                                        @php
                                            $statClass = match($log->execution_status) {
                                                'success' => 'bg-emerald-100 text-emerald-800',
                                                'failed' => 'bg-rose-100 text-rose-800',
                                                default => 'bg-slate-100 text-slate-700'
                                            };
                                        @endphp
                                        <span class="inline-block px-2 py-0.5 rounded font-sans font-semibold text-[11px] {{ $statClass }}">
                                            {{ $log->execution_status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $log->execution_time_ms ? $log->execution_time_ms.' ms' : '-' }}</td>
                                    <td class="px-4 py-3 text-right text-slate-400 font-sans">{{ $log->created_at->format('M d, H:i:s') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-slate-400 font-sans">No execution logs for this rule yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="border-t border-slate-100 p-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
