<x-app-layout>
    <div class="space-y-6" x-data="{ jsonModalOpen: false, activeLog: null }">
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Audit Trail Inspector (SCR-152)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Indelible, append-only record of every write, state transition, financial adjustment, and break-glass session. Retained for 7 years.
                </p>
            </div>
            <div class="mt-4 sm:mt-0">
                <span class="inline-flex items-center rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                    ✓ Append-Only Integrity
                </span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-200">
            <form method="GET" action="{{ route('settings.audit_logs') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <input 
                        type="text" 
                        name="action" 
                        value="{{ request('action') }}" 
                        placeholder="Filter by action (e.g. auth.login, organization.provisioned)..." 
                        class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none"
                    >
                </div>
                <div>
                    <select name="flag" class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-600 focus:outline-none">
                        <option value="">All Flags</option>
                        <option value="is_security_alert" {{ request('flag') === 'is_security_alert' ? 'selected' : '' }}>Security Incidents</option>
                        <option value="is_break_glass" {{ request('flag') === 'is_break_glass' ? 'selected' : '' }}>Break-Glass Sessions</option>
                        <option value="is_permission_change" {{ request('flag') === 'is_permission_change' ? 'selected' : '' }}>Permission Changes</option>
                        <option value="is_financial_action" {{ request('flag') === 'is_financial_action' ? 'selected' : '' }}>Financial Actions</option>
                        <option value="is_ai_action" {{ request('flag') === 'is_ai_action' ? 'selected' : '' }}>AI Agent Actions</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 transition">Filter</button>
                    @if(request()->hasAny(['action', 'flag']))
                        <a href="{{ route('settings.audit_logs') }}" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Audit Log Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Timestamp</th>
                            <th class="px-6 py-3.5">Action</th>
                            <th class="px-6 py-3.5">Actor</th>
                            <th class="px-6 py-3.5">Entity</th>
                            <th class="px-6 py-3.5">IP Address</th>
                            <th class="px-6 py-3.5 text-right">Diff Payload</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($logs as $log)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-4 text-xs font-mono text-slate-500 whitespace-nowrap">
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-900 font-mono text-xs">{{ $log->action }}</span>
                                        @if(isset($log->flags['is_security_alert']))
                                            <span class="inline-flex items-center rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">SECURITY</span>
                                        @endif
                                        @if(isset($log->flags['is_break_glass']))
                                            <span class="inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-800">BREAK-GLASS</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-slate-700">
                                    {{ $log->actor?->name ?? 'System' }}
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-500 truncate max-w-xs">
                                    {{ class_basename($log->auditable_type ?? 'N/A') }}
                                    @if($log->auditable_id)
                                        #{{ substr($log->auditable_id, 0, 8) }}
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-500">
                                    {{ $log->ip_address ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if($log->old_values || $log->new_values)
                                        <button 
                                            type="button" 
                                            @click="activeLog = {{ json_encode($log) }}; jsonModalOpen = true"
                                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-500"
                                        >
                                            View JSON &rarr;
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-sm text-slate-500">
                                    No audit log entries matching criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

        <!-- JSON Diff Inspector Modal -->
        <div x-show="jsonModalOpen" x-cloak class="relative z-50">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="jsonModalOpen = false"></div>
            <div class="fixed inset-0 z-10 overflow-y-auto p-4 sm:p-6 md:p-20 flex items-center justify-center">
                <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-black/5" @click.away="jsonModalOpen = false">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                        <h2 class="text-base font-bold text-slate-900">Audit JSON Diff Inspector</h2>
                        <button type="button" @click="jsonModalOpen = false" class="text-slate-400 hover:text-slate-600">&times;</button>
                    </div>

                    <div class="mt-4 space-y-4 text-xs font-mono">
                        <div x-show="activeLog?.old_values">
                            <p class="font-bold text-rose-700 uppercase mb-1">Old Values (Previous State):</p>
                            <pre class="bg-rose-50 border border-rose-200 p-3 rounded-xl overflow-x-auto text-rose-900 max-h-48" x-text="JSON.stringify(activeLog?.old_values, null, 2)"></pre>
                        </div>

                        <div x-show="activeLog?.new_values">
                            <p class="font-bold text-emerald-700 uppercase mb-1">New Values (Recorded State):</p>
                            <pre class="bg-emerald-50 border border-emerald-200 p-3 rounded-xl overflow-x-auto text-emerald-900 max-h-48" x-text="JSON.stringify(activeLog?.new_values, null, 2)"></pre>
                        </div>

                        <div x-show="activeLog?.flags">
                            <p class="font-bold text-slate-700 uppercase mb-1">Security / Event Flags:</p>
                            <pre class="bg-slate-50 border border-slate-200 p-2.5 rounded-xl text-slate-800" x-text="JSON.stringify(activeLog?.flags, null, 2)"></pre>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button type="button" @click="jsonModalOpen = false" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
