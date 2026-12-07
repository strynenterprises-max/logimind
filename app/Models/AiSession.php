<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiSession extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const TYPE_NEGOTIATION = 'negotiation';

    public const TYPE_INBOUND_QA = 'inbound_qa';

    public const TYPE_COPILOT = 'copilot';

    public const TYPE_OCR_AUDIT = 'ocr_audit';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_HUMAN_TAKEOVER = 'human_takeover';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'organization_id',
        'session_type',
        'channel',
        'status',
        'load_id',
        'customer_id',
        'broker_name',
        'broker_email',
        'broker_phone',
        'user_id',
        'context_data',
    ];

    protected $casts = [
        'context_data' => 'array',
    ];

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function turns(): HasMany
    {
        return $this->hasMany(NegotiationTurn::class)->orderBy('turn_number');
    }

    public function guardrailEvents(): HasMany
    {
        return $this->hasMany(GuardrailEvent::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(AiRecommendation::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
