<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RateAgreement extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'customer_id',
        'lane_origin_city',
        'lane_origin_state',
        'lane_dest_city',
        'lane_dest_state',
        'equipment_type',
        'rate_type',
        'base_rate',
        'fuel_surcharge_table',
        'effective_date',
        'expiration_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'base_rate' => 'decimal:2',
            'fuel_surcharge_table' => 'array',
            'effective_date' => 'date',
            'expiration_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
