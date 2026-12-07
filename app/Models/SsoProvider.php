<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SsoProvider extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    public const PROTOCOL_SAML2 = 'saml2';

    public const PROTOCOL_OIDC = 'oidc';

    protected $fillable = [
        'organization_id',
        'provider_name',
        'protocol',
        'entity_id',
        'sso_url',
        'slo_url',
        'x509_certificate',
        'metadata_url',
        'email_domain',
        'enforce_sso',
        'is_active',
    ];

    protected $casts = [
        'enforce_sso' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function isActive(): bool
    {
        return $this->is_active;
    }
}
