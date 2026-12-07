<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoicePayment extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const METHOD_CHECK = 'check';

    public const METHOD_ACH = 'ach';

    public const METHOD_WIRE = 'wire';

    public const METHOD_CREDIT_CARD = 'credit_card';

    public const METHOD_FACTORING = 'factoring';

    public const METHOD_CASH = 'cash';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_PARTIALLY_ALLOCATED = 'partially_allocated';

    public const STATUS_ALLOCATED = 'allocated';

    public const STATUS_VOID = 'void';

    protected $fillable = [
        'organization_id',
        'customer_id',
        'payment_number',
        'payment_method',
        'reference_number',
        'amount',
        'unallocated_amount',
        'payment_date',
        'status',
        'idempotency_key',
        'notes',
        'received_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'unallocated_amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'payment_id');
    }

    public function isFullyAllocated(): bool
    {
        return (float) $this->unallocated_amount <= 0.00;
    }

    public function recalculateUnallocated(): void
    {
        $allocatedTotal = (float) $this->allocations()->sum('amount');
        $unallocated = max(0.00, round((float) $this->amount - $allocatedTotal, 2));

        $status = self::STATUS_RECEIVED;
        if ($allocatedTotal >= (float) $this->amount) {
            $status = self::STATUS_ALLOCATED;
        } elseif ($allocatedTotal > 0) {
            $status = self::STATUS_PARTIALLY_ALLOCATED;
        }

        $this->update([
            'unallocated_amount' => $unallocated,
            'status' => $status,
        ]);
    }
}
