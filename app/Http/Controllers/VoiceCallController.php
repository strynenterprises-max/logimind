<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\VoiceCall;
use App\Services\AI\VoiceTelephonyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VoiceCallController extends Controller
{
    public function __construct(
        protected VoiceTelephonyService $voiceService
    ) {}

    /**
     * SCR-140: Voice Intelligence Monitor.
     */
    public function monitor(Request $request): View|JsonResponse
    {
        $calls = VoiceCall::with(['driver', 'customer', 'load', 'transcripts'])
            ->latest('started_at')
            ->paginate(15);

        $metrics = [
            'total_calls' => VoiceCall::count(),
            'active_calls' => VoiceCall::where('status', VoiceCall::STATUS_IN_PROGRESS)->count(),
            'avg_latency_ms' => round((float) VoiceCall::whereNotNull('avg_latency_ms')->avg('avg_latency_ms') ?: 1450, 0),
            'sms_fallbacks' => VoiceCall::where('sms_fallback_sent', true)->count(),
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'calls' => $calls,
                'metrics' => $metrics,
            ]);
        }

        return view('ai.voice-monitor', compact('calls', 'metrics'));
    }

    /**
     * AGT-07: Inbound Twilio Voice Webhook.
     * Returns TwiML XML greeting and opens real-time audio stream.
     */
    public function incoming(Request $request): Response|JsonResponse
    {
        $orgId = auth()->user()?->organization_id ?? Organization::first()?->id;

        $result = $this->voiceService->handleIncomingCall($request->all(), $orgId);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        // TwiML Response
        $twiml = '<?xml version="1.0" encoding="UTF-8"?>';
        $twiml .= '<Response>';
        $twiml .= '<Say voice="Polly.Matthew">'.$result['twiml_say'].'</Say>';
        $twiml .= '<Gather input="speech" action="/voice/twilio/turn?call_sid='.$result['call_sid'].'" timeout="3" speechTimeout="auto"/>';
        $twiml .= '</Response>';

        return response($twiml, 200)->header('Content-Type', 'text/xml');
    }

    /**
     * AGT-08: Process a voice conversational turn (STT -> Model II -> TTS).
     */
    public function turn(Request $request): Response|JsonResponse
    {
        $callSid = $request->input('call_sid') ?? $request->input('CallSid');
        $call = VoiceCall::where('call_sid', $callSid)->first();

        if (! $call) {
            abort(404, 'Voice call session not found.');
        }

        $speechResult = $request->input('SpeechResult') ?? $request->input('speech_text', 'Where is load LD-202611-0001?');

        $result = $this->voiceService->processVoiceTurn($call, $speechResult);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        // TwiML Response
        $twiml = '<?xml version="1.0" encoding="UTF-8"?>';
        $twiml .= '<Response>';
        $twiml .= '<Say voice="Polly.Matthew">'.$result['response_text'].'</Say>';
        $twiml .= '<Gather input="speech" action="/voice/twilio/turn?call_sid='.$call->call_sid.'" timeout="4" speechTimeout="auto"/>';
        $twiml .= '</Response>';

        return response($twiml, 200)->header('Content-Type', 'text/xml');
    }

    /**
     * AGT-09: Twilio Call Status Callback & Dropout Recovery.
     */
    public function status(Request $request): JsonResponse
    {
        $callSid = $request->input('CallSid') ?? $request->input('call_sid');
        $call = VoiceCall::where('call_sid', $callSid)->first();

        if (! $call) {
            return response()->json(['error' => 'Call not found'], 404);
        }

        $status = $request->input('CallStatus') ?? 'completed';
        $updatedCall = $this->voiceService->handleCallStatus($call, $status);

        return response()->json([
            'status' => $updatedCall->status,
            'sms_fallback_sent' => $updatedCall->sms_fallback_sent,
        ]);
    }

    /**
     * Simulate an interactive call directly from the UI for demo and test evaluation.
     */
    public function simulateCall(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'from_number' => ['required', 'string'],
            'spoken_query' => ['required', 'string'],
            'simulate_dropout' => ['boolean'],
        ]);

        $orgId = auth()->user()->organization_id;

        // 1. Ingest call
        $callData = $this->voiceService->handleIncomingCall([
            'From' => $validated['from_number'],
            'To' => '+18005550199',
            'CallSid' => 'SIM-'.Str::random(16),
        ], $orgId);

        $call = VoiceCall::find($callData['call_id']);

        // 2. Process turn
        $turnResult = $this->voiceService->processVoiceTurn($call, $validated['spoken_query']);

        // 3. If simulated dropout
        if ($request->boolean('simulate_dropout')) {
            $this->voiceService->handleCallStatus($call, 'dropped');
        } else {
            $this->voiceService->handleCallStatus($call, 'completed');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'call' => $call->fresh(['transcripts']),
                'turn_result' => $turnResult,
            ]);
        }

        return back()->with('success', "Simulated call processed in {$turnResult['turnaround_latency_ms']} ms. Response: \"{$turnResult['response_text']}\"");
    }
}
