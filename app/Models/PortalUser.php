<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PortalUser extends Model implements AuthenticatableContract
{
    use Authenticatable, BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const TYPE_SHIPPER = 'shipper';

    public const TYPE_BROKER = 'broker';

    public const TYPE_CARRIER = 'carrier';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_PENDING = 'pending';

    protected $fillable = [
        'organization_id',
        'customer_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'portal_type',
        'status',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function accessTokens(): HasMany
    {
        return $this->hasMany(PortalAccessToken::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(PortalActivityLog::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isShipper(): bool
    {
        return $this->portal_type === self::TYPE_SHIPPER;
    }

    public function isBroker(): bool
    {
        return $this->portal_type === self::TYPE_BROKER;
    }
}
