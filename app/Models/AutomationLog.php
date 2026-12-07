<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationLog extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'automation_logs';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_SKIPPED = 'skipped_conditions';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'organization_id',
        'automation_rule_id',
        'trigger_event',
        'trigger_payload',
        'execution_status',
        'action_results',
        'error_message',
        'execution_time_ms',
        'created_at',
    ];

    protected $casts = [
        'trigger_payload' => 'array',
        'action_results' => 'array',
        'execution_time_ms' => 'integer',
        'created_at' => 'datetime',
    ];

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'automation_rule_id');
    }
}
