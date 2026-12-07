<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NegotiationTurn extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'negotiation_turns';

    public const SPEAKER_BROKER = 'broker';

    public const SPEAKER_AI_AGENT = 'ai_agent';

    public const SPEAKER_DISPATCHER = 'human_dispatcher';

    protected $fillable = [
        'organization_id',
        'ai_session_id',
        'turn_number',
        'speaker',
        'message_text',
        'proposed_rate',
        'counter_rate',
        'floor_rate_calculated',
        'is_floor_overridden',
        'is_equipment_confirmed',
        'sentiment',
        'extracted_terms',
        'created_at',
    ];

    protected $casts = [
        'turn_number' => 'integer',
        'proposed_rate' => 'decimal:2',
        'counter_rate' => 'decimal:2',
        'floor_rate_calculated' => 'decimal:2',
        'is_floor_overridden' => 'boolean',
        'is_equipment_confirmed' => 'boolean',
        'extracted_terms' => 'array',
        'created_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AiSession::class, 'ai_session_id');
    }
}
