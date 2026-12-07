<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoadScoringRule extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'rule_name',
        'deadhead_weight',
        'rpm_weight',
        'equipment_weight',
        'driver_pref_weight',
        'max_deadhead_miles',
        'min_rate_per_mile',
        'is_active',
    ];

    protected $casts = [
        'deadhead_weight' => 'decimal:2',
        'rpm_weight' => 'decimal:2',
        'equipment_weight' => 'decimal:2',
        'driver_pref_weight' => 'decimal:2',
        'max_deadhead_miles' => 'integer',
        'min_rate_per_mile' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}
