<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalActivityLog extends Model
{
    use BelongsToTenant, HasUuids;

    public $timestamps = false;

    protected $table = 'portal_activity_logs';

    public const ACTION_VIEW_LOAD = 'view_load';

    public const ACTION_VIEW_INVOICE = 'view_invoice';

    public const ACTION_DOWNLOAD_DOCUMENT = 'download_document';

    public const ACTION_TRACK_SHIPMENT = 'track_shipment';

    protected $fillable = [
        'organization_id',
        'portal_user_id',
        'action',
        'resource_type',
        'resource_id',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function portalUser(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class);
    }
}
