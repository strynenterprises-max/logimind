<?php

namespace App\Http\Controllers;

use App\Models\EdiPartner;
use App\Models\EdiTransaction;
use App\Services\EdiParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EdiController extends Controller
{
    public function __construct(
        protected EdiParserService $ediService
    ) {}

    /**
     * EDI-02 & SCR-121: Inbound/Outbound EDI Transaction Log.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = EdiTransaction::with(['partner', 'load', 'invoice'])
            ->latest();

        if ($set = $request->input('transaction_set')) {
            $query->where('transaction_set', $set);
        }

        if ($dir = $request->input('direction')) {
            $query->where('direction', $dir);
        }

        if ($partnerId = $request->input('partner_id')) {
            $query->where('edi_partner_id', $partnerId);
        }

        $transactions = $query->paginate(15)->withQueryString();

        $partners = EdiPartner::orderBy('partner_name')->get();

        $metrics = [
            'total_transactions' => EdiTransaction::count(),
            'tenders_204' => EdiTransaction::where('transaction_set', '204')->count(),
            'status_214' => EdiTransaction::where('transaction_set', '214')->count(),
            'invoices_210' => EdiTransaction::where('transaction_set', '210')->count(),
            'acks_997' => EdiTransaction::where('transaction_set', '997')->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'transactions' => $transactions,
                'metrics' => $metrics,
            ]);
        }

        return view('edi.transactions.index', compact('transactions', 'partners', 'metrics'));
    }

    /**
     * SCR-121: Show raw EDI X12 transaction content & parsed segments.
     */
    public function show(Request $request, EdiTransaction $transaction): View|JsonResponse
    {
        $this->authorizeTenantAccess($transaction);

        $transaction->load(['partner', 'load', 'invoice', 'segments']);

        if ($request->wantsJson()) {
            return response()->json($transaction);
        }

        return view('edi.transactions.show', compact('transaction'));
    }

    /**
     * EDI-01: Inbound EDI Intake Endpoint.
     * Receives raw X12 payload (e.g. from trading partner FTP/AS2 or HTTP gateway).
     * Enforces BR-015 (Idempotency).
     */
    public function inbound(Request $request, string $partnerCode): Response|JsonResponse
    {
        $partner = EdiPartner::where('partner_code', $partnerCode)->first();

        if (! $partner) {
            abort(404, "EDI Partner [{$partnerCode}] not configured.");
        }

        if (! empty($partner->auth_secret)) {
            $providedSecret = $request->header('X-EDI-Secret') ?: $request->bearerToken();
            if (! $providedSecret || ! hash_equals((string) $partner->auth_secret, (string) $providedSecret)) {
                return response()->json(['error' => 'Unauthorized EDI partner credentials.'], 401);
            }
        }

        $rawContent = $request->getContent();
        if (empty($rawContent)) {
            $rawContent = $request->input('edi_content', '');
        }

        if (empty($rawContent)) {
            return response()->json(['error' => 'No EDI content provided.'], 400);
        }

        $transaction = $this->ediService->ingestInbound($partner, $rawContent, auth()->user());

        // Find or return generated 997 Functional Acknowledgment
        $ack = EdiTransaction::where('ack_control_number', $transaction->control_number)->latest()->first();

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'EDI transmission ingested successfully.',
                'transaction_id' => $transaction->id,
                'control_number' => $transaction->control_number,
                'status' => $transaction->status,
                'load_id' => $transaction->load_id,
                'ack_content' => $ack?->raw_content,
            ], 200);
        }

        // Return raw 997 EDI response text for AS2/X12 client
        return response($ack?->raw_content ?? "OK {$transaction->control_number}", 200)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * SCR-120: EDI Partner Configuration & Mapping Screen.
     */
    public function partnersIndex(Request $request): View|JsonResponse
    {
        $partners = EdiPartner::withCount(['transactions', 'profiles'])->paginate(15);

        if ($request->wantsJson()) {
            return response()->json($partners);
        }

        return view('edi.partners.index', compact('partners'));
    }

    /**
     * SCR-120: Store new EDI Trading Partner.
     */
    public function storePartner(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'partner_name' => ['required', 'string', 'max:255'],
            'partner_code' => ['required', 'string', 'max:50'],
            'isa_sender_id' => ['nullable', 'string', 'max:30'],
            'isa_receiver_id' => ['nullable', 'string', 'max:30'],
            'gs_sender_id' => ['nullable', 'string', 'max:30'],
            'gs_receiver_id' => ['nullable', 'string', 'max:30'],
            'auto_ack_997' => ['boolean'],
            'auto_accept_204' => ['boolean'],
            'status' => ['required', 'string', 'in:active,testing,inactive'],
        ]);

        $validated['auto_ack_997'] = $request->boolean('auto_ack_997');
        $validated['auto_accept_204'] = $request->boolean('auto_accept_204');

        $partner = EdiPartner::create($validated);

        if ($request->wantsJson()) {
            return response()->json($partner, 201);
        }

        return back()->with('success', "EDI partner [{$partner->partner_name}] configured successfully.");
    }

    protected function authorizeTenantAccess(EdiTransaction $tx): void
    {
        $tenantId = auth()->user()?->organization_id;
        if (! auth()->user()?->is_super_admin && $tx->organization_id !== $tenantId) {
            abort(404);
        }
    }
}
