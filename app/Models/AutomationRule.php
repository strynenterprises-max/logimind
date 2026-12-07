<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AutomationRule extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    // Standard Trigger Events
    public const EVENT_LOAD_STATUS_CHANGED = 'load.status_changed';

    public const EVENT_DOCUMENT_POD_VERIFIED = 'document.pod_verified';

    public const EVENT_DISPATCH_ASSIGNED = 'dispatch.assigned';

    public const EVENT_DISPATCH_EXCEPTION = 'dispatch.exception_logged';

    public const EVENT_INVOICE_CREATED = 'invoice.created';

    public const EVENT_PAYMENT_RECEIVED = 'payment.received';

    public const EVENT_MAINTENANCE_OVERDUE = 'maintenance.overdue';

    protected $fillable = [
        'organization_id',
        'name',
        'description',
        'trigger_event',
        'conditions',
        'actions',
        'execution_count',
        'last_triggered_at',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'conditions' => 'array',
        'actions' => 'array',
        'execution_count' => 'integer',
        'last_triggered_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AutomationLog::class);
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }
}
