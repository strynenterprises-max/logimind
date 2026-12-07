<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoadCommodity extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'load_id',
        'stop_id',
        'description',
        'weight_lbs',
        'piece_count',
        'packaging_type',
        'is_hazardous',
        'hazmat_class',
        'temperature_required',
        'temperature_unit',
        'declared_value',
    ];

    protected function casts(): array
    {
        return [
            'weight_lbs' => 'decimal:2',
            'piece_count' => 'integer',
            'is_hazardous' => 'boolean',
            'temperature_required' => 'decimal:2',
            'declared_value' => 'decimal:2',
        ];
    }

    public function freightLoad(): BelongsTo
    {
        return $this->belongsTo(Load::class, 'load_id');
    }

    public function getLoadAttribute(): ?Load
    {
        return $this->freightLoad;
    }

    public function stop(): BelongsTo
    {
        return $this->belongsTo(LoadStop::class);
    }
}
