<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EdiTransaction extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const STATUS_RECEIVED = 'received';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_ACKNOWLEDGED = 'acknowledged';

    public const STATUS_ERROR = 'error';

    public const DIRECTION_INBOUND = 'inbound';

    public const DIRECTION_OUTBOUND = 'outbound';

    protected $fillable = [
        'organization_id',
        'edi_partner_id',
        'control_number',
        'transaction_set',
        'direction',
        'status',
        'raw_content',
        'parsed_data',
        'error_message',
        'load_id',
        'invoice_id',
        'ack_control_number',
        'idempotency_hash',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'parsed_data' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(EdiPartner::class, 'edi_partner_id');
    }

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function segments(): HasMany
    {
        return $this->hasMany(EdiSegment::class)->orderBy('segment_index');
    }

    public function isProcessed(): bool
    {
        return in_array($this->status, [self::STATUS_PROCESSED, self::STATUS_ACKNOWLEDGED], true);
    }
}
