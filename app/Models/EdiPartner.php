<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EdiPartner extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_TESTING = 'testing';

    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'organization_id',
        'partner_name',
        'partner_code',
        'isa_sender_id',
        'isa_receiver_id',
        'gs_sender_id',
        'gs_receiver_id',
        'element_delimiter',
        'sub_element_delimiter',
        'segment_terminator',
        'auth_secret',
        'auto_ack_997',
        'auto_accept_204',
        'status',
    ];

    protected $hidden = [
        'auth_secret',
    ];

    protected function casts(): array
    {
        return [
            'auto_ack_997' => 'boolean',
            'auto_accept_204' => 'boolean',
        ];
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(EdiProfile::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(EdiTransaction::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
