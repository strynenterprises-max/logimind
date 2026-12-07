<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRecommendation extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const AGENT_NEGOTIATOR = 'negotiator';

    public const AGENT_INBOUND_QA = 'inbound_qa';

    public const AGENT_DISPATCH_SCORER = 'dispatch_scorer';

    public const AGENT_REVENUE = 'revenue';

    public const AGENT_OCR_ACCOUNTING = 'ocr_accounting';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_AUTO_EXECUTED = 'auto_executed';

    public const RISK_LOW = 'low';

    public const RISK_MEDIUM = 'medium';

    public const RISK_HIGH_FINANCIAL = 'high_financial';

    protected $fillable = [
        'organization_id',
        'agent_type',
        'action_type',
        'risk_level',
        'load_id',
        'ai_session_id',
        'summary',
        'proposed_payload',
        'confidence',
        'status',
        'requires_approval',
        'acted_by',
        'review_notes',
        'acted_at',
    ];

    protected $casts = [
        'proposed_payload' => 'array',
        'confidence' => 'decimal:2',
        'requires_approval' => 'boolean',
        'acted_at' => 'datetime',
    ];

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AiSession::class, 'ai_session_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
