<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use BelongsToTenant, HasFactory, HasUuids;

    public const TYPE_BASE_FREIGHT = 'base_freight';

    public const TYPE_FUEL_SURCHARGE = 'fuel_surcharge';

    public const TYPE_DETENTION = 'detention';

    public const TYPE_LAYOVER = 'layover';

    public const TYPE_LUMPER = 'lumper';

    public const TYPE_STOP_OFF = 'stop_off';

    public const TYPE_TOLL = 'toll';

    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'organization_id',
        'invoice_id',
        'item_type',
        'description',
        'quantity',
        'rate',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
