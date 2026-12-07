<?php

namespace App\Services;

use App\Models\DriverSettlement;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use Illuminate\Support\Facades\DB;

class InvoiceNumberService
{
    /**
     * Generate next sequential invoice number for an organization in format INV-YYYYMM-XXXX.
     */
    public function generateInvoiceNumber(string $organizationId): string
    {
        $prefix = 'INV-'.date('Ym').'-';

        return DB::transaction(function () use ($organizationId, $prefix) {
            $latest = Invoice::withoutTenancy()
                ->where('organization_id', $organizationId)
                ->where('invoice_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('invoice_number')
                ->value('invoice_number');

            if ($latest) {
                $lastSequence = (int) substr($latest, strlen($prefix));
                $nextSequence = $lastSequence + 1;
            } else {
                $nextSequence = 1;
            }

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate next sequential payment number for an organization in format PAY-YYYYMM-XXXX.
     */
    public function generatePaymentNumber(string $organizationId): string
    {
        $prefix = 'PAY-'.date('Ym').'-';

        return DB::transaction(function () use ($organizationId, $prefix) {
            $latest = InvoicePayment::withoutTenancy()
                ->where('organization_id', $organizationId)
                ->where('payment_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('payment_number')
                ->value('payment_number');

            if ($latest) {
                $lastSequence = (int) substr($latest, strlen($prefix));
                $nextSequence = $lastSequence + 1;
            } else {
                $nextSequence = 1;
            }

            return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Generate next sequential settlement number for an organization in format SET-YYYYMM-XXXX.
     */
    public function generateSettlementNumber(string $organizationId): string
    {
        $prefix = 'SET-'.date('Ym').'-';

        return DB::transaction(function () use ($organizationId, $prefix) {
            $latest = DriverSettlement::withoutTenancy()
                ->where('organization_id', $organizationId)
                ->where('settlement_number', 'like', "{$prefix}%")
                ->lockForUpdate()
                ->orderByDesc('settlement_number')
                ->value('settlement_number');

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
