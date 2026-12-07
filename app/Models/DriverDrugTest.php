<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriverDrugTest extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const TYPE_PRE_EMPLOYMENT = 'pre_employment';

    public const TYPE_RANDOM = 'random';

    public const TYPE_POST_ACCIDENT = 'post_accident';

    public const TYPE_REASONABLE_SUSPICION = 'reasonable_suspicion';

    public const TYPE_RETURN_TO_DUTY = 'return_to_duty';

    public const TYPE_FOLLOW_UP = 'follow_up';

    public const RESULT_NEGATIVE = 'negative';

    public const RESULT_POSITIVE = 'positive';

    public const RESULT_REFUSAL = 'refusal';

    public const RESULT_DILUTE = 'dilute';

    public const RESULT_PENDING = 'pending';

    protected $fillable = [
        'organization_id',
        'driver_id',
        'test_type',
        'test_date',
        'result',
        'testing_lab_name',
        'clearinghouse_reported',
        'mro_verified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'test_date' => 'date',
            'clearinghouse_reported' => 'boolean',
            'mro_verified_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function isNegative(): bool
    {
        return $this->result === self::RESULT_NEGATIVE;
    }

    public function isFailed(): bool
    {
        return in_array($this->result, [self::RESULT_POSITIVE, self::RESULT_REFUSAL], true);
    }
}
