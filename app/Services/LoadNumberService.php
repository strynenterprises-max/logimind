<?php

namespace App\Services;

use App\Models\Load;
use Illuminate\Support\Facades\DB;

class LoadNumberService
{
    /**
     * Generate next sequential load number for an organization in format LD-YYYYMM-XXXX.
     */
    public function generate(string $organizationId): string
    {
        $prefix = 'LD-'.date('Ym').'-';

        return DB::transaction(function () use ($organizationId, $prefix) {
            $latest = Load::withoutTenancy()
                ->where('organization_id', $organizationId)
                ->where('load_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('load_number')
                ->value('load_number');

            if ($latest) {
                $lastSequence = (int) substr($latest, strlen($prefix));
                $nextSequence = $lastSequence + 1;
            } else {
                $nextSequence = 1;
            }

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
