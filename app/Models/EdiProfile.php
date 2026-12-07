<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EdiProfile extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'edi_partner_id',
        'transaction_set',
        'direction',
        'mapping_config',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'mapping_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(EdiPartner::class, 'edi_partner_id');
    }
}
