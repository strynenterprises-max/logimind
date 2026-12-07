<x-app-layout>
    <div class="space-y-6" x-data="{ ocrModal: false, activeOcr: null }">
        <!-- Header -->
        <div class="sm:flex sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('ai.command_center') }}" class="text-xs text-indigo-600 hover:underline">&larr; Back to AI Command Center</a>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">Human-in-the-Loop Review Queue (SCR-131)</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Audit high-risk AI financial proposals (BR-013) and review low-confidence OCR document extractions under 85% accuracy (BR-020).
                </p>
            </div>
            <div class="mt-4 sm:mt-0 flex gap-2">
                <a href="{{ route('ai.command_center') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    AI Command Center (SCR-130)
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <!-- Metric KPI Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">High-Risk AI Approvals (BR-013)</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-purple-600">{{ $metrics['pending_ai_recommendations'] }}</dd>
                <div class="mt-1 text-xs text-purple-600 font-medium">Pending dispatcher signoff</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Low-Confidence OCR (< 85%) (BR-020)</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ $metrics['pending_low_conf_ocr'] }}</dd>
                <div class="mt-1 text-xs text-amber-600 font-medium">Rate Cons &amp; PODs needing human review</div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm border border-slate-200">
                <dt class="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">Approved Recommendations YTD</dt>
                <dd class="mt-2 text-3xl font-bold tracking-tight text-emerald-600">{{ $metrics['approved_ytd'] }}</dd>
                <div class="mt-1 text-xs text-emerald-600 font-medium">Executed by human supervisors</div>
            </div>
        </div>

        <!-- Section 1: High-Risk AI Proposals (BR-013) -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">High-Risk Financial AI Action Recommendations (BR-013)</h2>
                    <p class="text-xs text-slate-500">AI agents propose actions; human authorization is required before execution.</p>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($recommendations as $rec)
                    <div class="p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 hover:bg-slate-50/70 transition">
                        <div class="space-y-1.5 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="rounded-lg bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-xs font-bold font-mono text-indigo-700 capitalize">
                                    {{ $rec->agent_type }} &bull; {{ str_replace('_', ' ', $rec->action_type) }}
                                </span>
                                <span class="rounded-full bg-rose-50 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-700 uppercase">
                                    {{ $rec->risk_level }}
                                </span>
                                <span class="text-xs text-slate-400 font-mono">Confidence: {{ (int)($rec->confidence * 100) }}%</span>
                            </div>

                            <p class="text-xs font-medium text-slate-900 leading-relaxed">{{ $rec->summary }}</p>

                            @if($rec->load)
                                <div class="text-[11px] text-slate-500">
                                    Correlated Load: <a href="{{ route('loads.show', $rec->load) }}" class="font-mono text-indigo-600 hover:underline font-bold">{{ $rec->load->load_number }}</a>
                                </div>
                            @endif
                        </div>

                        <!-- Action Controls -->
                        <div class="flex items-center gap-2 shrink-0">
                            <form action="{{ route('ai.recommendation.act', $rec) }}" method="POST">
                                @csrf
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-500 transition">
                                    &check; Authorize &amp; Execute
                                </button>
                            </form>
                            <form action="{{ route('ai.recommendation.act', $rec) }}" method="POST">
                                @csrf
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                                    Reject
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="py-10 text-center text-xs text-slate-400">
                        Zero pending high-risk AI recommendations. All proposals audited.
                    </p>
                @endforelse
            </div>

            @if($recommendations->hasPages())
                <div class="border-t border-slate-100 p-3">
                    {{ $recommendations->links() }}
                </div>
            @endif
        </div>

        <!-- Section 2: Low-Confidence OCR Review Queue (BR-020) -->
        <div class="rounded-2xl bg-white shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Low-Confidence OCR Document Extractions (&lt; 85%) (BR-020)</h2>
                    <p class="text-xs text-slate-500">Review unreadable or low-resolution rate confirmations and delivery receipts.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4">Document File</th>
                            <th class="px-6 py-4">Category</th>
                            <th class="px-6 py-4">Confidence Score</th>
                            <th class="px-6 py-4">Extracted Rate Terms</th>
                            <th class="px-6 py-4">Requires Review</th>
                            <th class="px-6 py-4 text-right">Human Verification</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($ocrExtractions as $ocr)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-6 py-4 font-mono text-xs font-bold text-slate-900">
                                    {{ $ocr->document->file_name ?? 'Document' }}
                                </td>
                                <td class="px-6 py-4 capitalize text-xs text-slate-700">
                                    {{ str_replace('_', ' ', $ocr->document_type) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-mono font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        {{ (int)($ocr->confidence_score * 100) }}% Accuracy
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs font-mono text-slate-700">
                                    Rate: ${{ number_format($ocr->extracted_fields['rate_amount'] ?? 0, 2) }} &bull; FSC: ${{ number_format($ocr->extracted_fields['fuel_surcharge'] ?? 0, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">
                                        &excl; Human Review Gate (BR-020)
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right space-x-2">
                                    @if($ocr->document)
                                        <a href="{{ route('documents.signed_url', $ocr->document) }}" target="_blank" class="text-xs text-slate-600 hover:text-slate-900 font-semibold">
                                            Inspect File
                                        </a>
                                    @endif
                                    <button type="button" @click="activeOcr = {{ json_encode($ocr) }}; ocrModal = true" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500 shadow-sm transition">
                                        Verify &amp; Approve &rarr;
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                                    Zero low-confidence OCR documents in review queue. Extraction accuracy above 85% threshold.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($ocrExtractions->hasPages())
                <div class="border-t border-slate-100 p-3">
                    {{ $ocrExtractions->links() }}
                </div>
            @endif
        </div>

        <!-- Verify OCR Extraction Modal -->
        <div x-show="ocrModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" x-cloak>
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4" @click.away="ocrModal = false">
                <h3 class="text-base font-bold text-slate-900">Verify &amp; Approve OCR Fields (BR-020)</h3>
                <p class="text-xs text-slate-500">Confirm or correct rate confirmation fields extracted with sub-85% confidence score.</p>

                <form :action="`/ai/ocr/${activeOcr?.id}/approve`" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Freight Rate Amount ($ USD) *</label>
                        <input type="number" step="0.01" name="rate_amount" :value="activeOcr?.extracted_fields?.rate_amount" required class="w-full rounded-xl border-slate-300 text-xs font-mono font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Fuel Surcharge ($ USD)</label>
                        <input type="number" step="0.01" name="fuel_surcharge" :value="activeOcr?.extracted_fields?.fuel_surcharge" class="w-full rounded-xl border-slate-300 text-xs font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Review Decision *</label>
                        <select name="action" class="w-full rounded-xl border-slate-300 text-xs">
                            <option value="approve">Approve Verified Values</option>
                            <option value="reject">Reject Document as Unreadable</option>
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="ocrModal = false" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">Sign Off Extraction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
