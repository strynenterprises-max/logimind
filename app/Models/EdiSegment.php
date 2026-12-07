<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EdiSegment extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'edi_transaction_id',
        'segment_tag',
        'segment_index',
        'elements',
    ];

    protected function casts(): array
    {
        return [
            'segment_index' => 'integer',
            'elements' => 'array',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(EdiTransaction::class, 'edi_transaction_id');
    }
}
