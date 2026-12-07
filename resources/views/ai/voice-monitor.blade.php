<x-app-layout>
    <div class="space-y-6" x-data="{ simModal: false, selectedCall: null }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('ai.command_center') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to AI Command Center</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Voice Telephony &amp; Intelligence Monitor (SCR-140)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Twilio Voice Webhooks, Faster-Whisper (STT), streaming TTS, caller triage, turnaround latency (&lt; 2.0s), and automatic SMS fallback.
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('ai.command_center') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    AI Command Center (SCR-130)
                </a>
                <button type="button" @click="simModal = true" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 transition">
                    + Simulate Live Voice Call
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Total Telephony Calls</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $metrics['total_calls'] }}</dd>
                <div class="mt-1 text-xs text-indigo-600 font-medium">Inbound driver &amp; broker check-calls</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Turnaround Latency Target</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['avg_latency_ms'] }} ms</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Production target &lt; 2,000 ms (&check; Compliant)</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Active Live Calls</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-blue-600">{{ $metrics['active_calls'] }}</dd>
                <div class="mt-1 text-xs text-slate-400">Audio stream in progress</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Dropout SMS Fallbacks</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['sms_fallbacks'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Resilience texts sent on disconnect</div>
            </div>
        </div>

        <!-- Calls Registry Table -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Voice Telephony Call Feed &amp; Latency Log</h2>
                    <p class="text-xs text-slate-500">Twilio Webhook endpoint: <code>/voice/twilio/incoming</code> (AGT-07)</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Call SID</th>
                            <th class="px-6 py-4">Caller Identity</th>
                            <th class="px-6 py-4">Triage Role</th>
                            <th class="px-6 py-4">Turnaround Latency</th>
                            <th class="px-6 py-4">Duration</th>
                            <th class="px-6 py-4">Dropout SMS</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Transcript</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($calls as $call)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono font-bold text-xs text-slate-900">
                                    {{ substr($call->call_sid, 0, 16) }}...
                                </td>
                                <td class="px-6 py-4 text-xs font-semibold text-slate-800">
                                    {{ $call->from_number }}
                                    @if($call->driver)
                                        <span class="text-indigo-600 block">Driver: {{ $call->driver->full_name }}</span>
                                    @elseif($call->customer)
                                        <span class="text-emerald-600 block">Shipper: {{ $call->customer->name }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-semibold uppercase text-slate-700">
                                        {{ $call->caller_type }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs font-bold {{ $call->avg_latency_ms < 2000 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $call->avg_latency_ms ? number_format($call->avg_latency_ms).' ms' : 'In Progress' }}
                                </td>
                                <td class="px-6 py-4 font-mono text-xs text-slate-600">
                                    {{ $call->duration_seconds }}s
                                </td>
                                <td class="px-6 py-4">
                                    @if($call->sms_fallback_sent)
                                        <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                            &check; SMS Sent
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">Normal</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize {{ $call->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($call->status === 'dropped' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800') }}">
                                        {{ $call->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button type="button" @click="selectedCall = {{ json_encode($call) }}" class="rounded-lg bg-slate-100 border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                                        View Transcript ({{ $call->transcripts->count() }}) &rarr;
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    No telephony voice calls logged. Click above to simulate an incoming call.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($calls->hasPages())
                <div class="border-t border-slate-100 p-3">
                    {{ $calls->links() }}
                </div>
            @endif
        </div>

        <!-- Selected Call Transcript Slide-Over / Card -->
        <div x-show="selectedCall" class="rounded-2xl bg-slate-900 p-6 shadow-xl border border-slate-800 space-y-4 text-white" x-cloak>
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-mono font-bold text-indigo-400" x-text="selectedCall?.call_sid"></span>
                    <span class="text-xs text-slate-400" x-text="`(${selectedCall?.caller_type} &bull; ${selectedCall?.from_number})`"></span>
                </div>
                <button type="button" @click="selectedCall = null" class="text-slate-400 hover:text-white">&times; Close</button>
            </div>

            <div class="space-y-3 max-h-72 overflow-y-auto pr-1 text-xs font-sans">
                <template x-for="t in selectedCall?.transcripts" :key="t.id">
                    <div :class="t.speaker === 'caller' ? 'text-right' : 'text-left'">
                        <div class="text-[10px] text-slate-500 font-mono mb-0.5" x-text="`${t.speaker.toUpperCase()} &bull; ${t.latency_turnaround_ms ? t.latency_turnaround_ms + ' ms' : ''}`"></div>
                        <div 
                            :class="t.speaker === 'caller' ? 'bg-indigo-600 text-white rounded-xl inline-block p-3 max-w-[85%]' : 'bg-slate-800 text-slate-200 border border-slate-700 rounded-xl inline-block p-3 max-w-[90%] text-left'"
                            x-text="t.text"
                        ></div>
                    </div>
                </template>
            </div>

            <template x-if="selectedCall?.sms_fallback_sent">
                <div class="rounded-xl bg-amber-500/10 border border-amber-500/20 p-3 text-xs text-amber-200">
                    <strong>SMS Fallback Dispatched to Caller:</strong>
                    <p class="mt-1 font-mono" x-text="selectedCall?.sms_fallback_text"></p>
                </div>
            </template>
        </div>

        <!-- Simulate Call Modal -->
        <div x-show="simModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="simModal = false">
                <h3 class="text-base font-bold text-slate-900">Simulate Live Voice Call Turnaround</h3>
                <p class="text-xs text-slate-500">Test caller triage, Whisper speech transcription, Model II reasoning, and &lt; 2.0s audio turnaround.</p>

                <form action="{{ route('voice.simulate') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Caller Phone Number *</label>
                        <input type="text" name="from_number" value="+13125550199" required class="w-full rounded-xl border-slate-300 text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Caller Spoken Utterance (STT Prompt) *</label>
                        <textarea name="spoken_query" rows="3" required class="w-full rounded-xl border-slate-300 text-xs">Where is my shipment load LD-202611-0001 right now?</textarea>
                    </div>

                    <div class="pt-1">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="simulate_dropout" value="1" class="rounded border-slate-300 text-rose-600">
                            <span class="text-xs font-semibold text-rose-800">Simulate Call Disconnect / Drop (Triggers SMS Fallback)</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="simModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Execute Voice Call</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
