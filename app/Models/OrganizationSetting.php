<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationSetting extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'cost_per_mile',
        'min_margin_percentage',
        'require_pod_for_invoice',
        'auto_invoice_on_pod',
        'default_payment_terms_days',
        'invoice_approval_threshold',
        'timezone',
        'currency',
        'settings_data',
    ];

    protected function casts(): array
    {
        return [
            'cost_per_mile' => 'decimal:2',
            'min_margin_percentage' => 'decimal:2',
            'require_pod_for_invoice' => 'boolean',
            'auto_invoice_on_pod' => 'boolean',
            'default_payment_terms_days' => 'integer',
            'invoice_approval_threshold' => 'decimal:2',
            'settings_data' => 'array',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}
