<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EldIntegration extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const PROVIDER_SAMSARA = 'samsara';

    public const PROVIDER_MOTIVE = 'motive';

    public const PROVIDER_GEOTAB = 'geotab';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_ERROR = 'error';

    protected $fillable = [
        'organization_id',
        'provider',
        'api_key',
        'webhook_secret',
        'status',
        'last_synced_at',
        'settings',
    ];

    protected $hidden = [
        'api_key',
        'webhook_secret',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'last_synced_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
