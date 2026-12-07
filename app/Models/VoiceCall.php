<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoiceCall extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const STATUS_INITIATED = 'initiated';

    public const STATUS_RINGING = 'ringing';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_DROPPED = 'dropped';

    protected $fillable = [
        'organization_id',
        'call_sid',
        'direction',
        'from_number',
        'to_number',
        'caller_type',
        'driver_id',
        'customer_id',
        'load_id',
        'status',
        'duration_seconds',
        'avg_latency_ms',
        'sms_fallback_sent',
        'sms_fallback_text',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'avg_latency_ms' => 'decimal:2',
        'sms_fallback_sent' => 'boolean',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function transcripts(): HasMany
    {
        return $this->hasMany(VoiceTranscript::class)->orderBy('sequence');
    }

    public function events(): HasMany
    {
        return $this->hasMany(VoiceEvent::class);
    }
}
