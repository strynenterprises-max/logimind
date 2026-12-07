<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoiceTranscript extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'voice_transcripts';

    public const SPEAKER_CALLER = 'caller';

    public const SPEAKER_AI_AGENT = 'ai_agent';

    protected $fillable = [
        'organization_id',
        'voice_call_id',
        'sequence',
        'speaker',
        'text',
        'stt_confidence',
        'latency_turnaround_ms',
        'intent_detected',
        'created_at',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'stt_confidence' => 'decimal:2',
        'latency_turnaround_ms' => 'integer',
        'created_at' => 'datetime',
    ];

    public function call(): BelongsTo
    {
        return $this->belongsTo(VoiceCall::class, 'voice_call_id');
    }
}
