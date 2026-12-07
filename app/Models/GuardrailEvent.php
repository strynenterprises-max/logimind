<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuardrailEvent extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'guardrail_events';

    public const RULE_FLOOR_RATE = 'BR-016';

    public const RULE_EQUIPMENT_LOCK = 'BR-017';

    public const RULE_APPROVAL_GATE = 'BR-013';

    protected $fillable = [
        'organization_id',
        'ai_session_id',
        'load_id',
        'rule_code',
        'action_taken',
        'proposed_value',
        'enforced_value',
        'rationale',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'proposed_value' => 'decimal:2',
        'enforced_value' => 'decimal:2',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AiSession::class, 'ai_session_id');
    }

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }
}
