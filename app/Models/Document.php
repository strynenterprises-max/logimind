<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const CATEGORY_RATE_CONFIRMATION = 'rate_confirmation';

    public const CATEGORY_BILL_OF_LADING = 'bill_of_lading';

    public const CATEGORY_PROOF_OF_DELIVERY = 'proof_of_delivery';

    public const CATEGORY_LUMPER_RECEIPT = 'lumper_receipt';

    public const CATEGORY_SCALE_TICKET = 'scale_ticket';

    public const CATEGORY_FUEL_RECEIPT = 'fuel_receipt';

    public const CATEGORY_INSPECTION_REPORT = 'inspection_report';

    public const CATEGORY_CDL_COPY = 'cdl_copy';

    public const CATEGORY_MEDICAL_CARD = 'medical_card';

    public const CATEGORY_INSURANCE_CERTIFICATE = 'insurance_certificate';

    public const CATEGORY_OTHER = 'other';

    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_NEEDS_REVIEW = 'needs_review';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'organization_id',
        'documentable_type',
        'documentable_id',
        'category',
        'file_name',
        'file_path',
        'mime_type',
        'file_size_bytes',
        'status',
        'ocr_data',
        'ocr_confidence',
        'rejection_reason',
        'verified_at',
        'verified_by',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'ocr_data' => 'array',
            'ocr_confidence' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(DocumentAccessLog::class);
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }
}
