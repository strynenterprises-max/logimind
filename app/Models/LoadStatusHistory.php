<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoadStatusHistory extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'load_status_history';

    protected $fillable = [
        'organization_id',
        'load_id',
        'actor_id',
        'from_status',
        'to_status',
        'reason',
        'latitude',
        'longitude',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'metadata' => 'array',
            'created_at' => 'datetime',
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

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
