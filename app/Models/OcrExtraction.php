<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OcrExtraction extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_EDITED = 'edited';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'organization_id',
        'document_id',
        'load_id',
        'document_type',
        'confidence_score',
        'requires_human_review',
        'extracted_fields',
        'review_status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'confidence_score' => 'decimal:2',
        'requires_human_review' => 'boolean',
        'extracted_fields' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPendingReview(): bool
    {
        return $this->requires_human_review && $this->review_status === self::STATUS_PENDING;
    }
}
