<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoadStop extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'load_id',
        'stop_sequence',
        'stop_type',
        'facility_name',
        'address_line1',
        'address_line2',
        'city',
        'state',
        'postal_code',
        'country',
        'appointment_required',
        'appointment_window_start',
        'appointment_window_end',
        'estimated_arrival_at',
        'actual_arrival_at',
        'actual_departure_at',
        'contact_name',
        'contact_phone',
        'reference_numbers',
        'special_instructions',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'stop_sequence' => 'integer',
            'appointment_required' => 'boolean',
            'appointment_window_start' => 'datetime',
            'appointment_window_end' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'actual_departure_at' => 'datetime',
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

    public function getFullAddressAttribute(): string
    {
        $line2 = $this->address_line2 ? " {$this->address_line2}," : '';

        return "{$this->address_line1},{$line2} {$this->city}, {$this->state} {$this->postal_code}";
    }
}
