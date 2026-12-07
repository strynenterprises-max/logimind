<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\DriverSettlement;
use App\Models\FinancialTransaction;
use App\Models\Load;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollSettlementService
{
    public function __construct(
        protected InvoiceNumberService $numberService,
        protected AuditService $auditService
    ) {}

    /**
     * PRL-01: Generate driver payroll settlement statement for a pay period.
     * Enforces BR-008 (One settlement per driver and period).
     *
     * @throws ValidationException
     */
    public function generate(
        Driver $driver,
        string $periodStart,
        string $periodEnd,
        ?User $actor = null,
        array $deductions = []
    ): DriverSettlement {
        // BR-008: One settlement per driver and period
        $existingSettlement = DriverSettlement::where('organization_id', $driver->organization_id)
            ->where('driver_id', $driver->id)
            ->where('pay_period_start', $periodStart)
            ->where('pay_period_end', $periodEnd)
            ->where('status', '!=', DriverSettlement::STATUS_VOID)
            ->first();

        if ($existingSettlement) {
            throw ValidationException::withMessages([
                'driver_id' => [
                    "A settlement statement [{$existingSettlement->settlement_number}] already exists for driver [{$driver->full_name}] for period {$periodStart} to {$periodEnd} (BR-008).",
                ],
            ])->status(409);
        }

        return DB::transaction(function () use ($driver, $periodStart, $periodEnd, $actor, $deductions) {
            $settlementNumber = $this->numberService->generateSettlementNumber($driver->organization_id);

            $settlement = DriverSettlement::create([
                'organization_id' => $driver->organization_id,
                'driver_id' => $driver->id,
                'settlement_number' => $settlementNumber,
                'pay_period_start' => $periodStart,
                'pay_period_end' => $periodEnd,
                'status' => DriverSettlement::STATUS_DRAFT,
                'total_miles' => 0.00,
                'gross_pay' => 0.00,
                'total_deductions' => 0.00,
                'total_reimbursements' => 0.00,
                'net_pay' => 0.00,
                'created_by' => $actor?->id ?? auth()->id(),
            ]);

            // Query completed/delivered loads for this driver within the pay period
            $completedLoads = Load::where('organization_id', $driver->organization_id)
                ->where('driver_id', $driver->id)
                ->whereIn('status', [
                    Load::STATUS_DELIVERED,
                    Load::STATUS_POD_PENDING,
                    Load::STATUS_POD_RECEIVED,
                    Load::STATUS_POD_VERIFIED,
                    Load::STATUS_READY_TO_INVOICE,
                    Load::STATUS_INVOICED,
                    Load::STATUS_PAID,
                ])
                ->whereBetween('updated_at', [$periodStart.' 00:00:00', $periodEnd.' 23:59:59'])
                ->get();

            $totalMiles = 0.0;
            $totalGross = 0.0;

            foreach ($completedLoads as $load) {
                $miles = (float) $load->total_miles;
                $totalMiles += $miles;
                $loadAmount = 0.0;

                if ($driver->pay_type === 'per_mile') {
                    $rate = (float) $driver->pay_rate;
                    $loadAmount = round($miles * $rate, 2);
                    $description = "Load {$load->load_number}: {$miles} mi @ \${$rate}/mi";
                } elseif ($driver->pay_type === 'percentage') {
                    $percent = (float) $driver->pay_rate;
                    $loadGross = (float) $load->total_rate;
                    $loadAmount = round($loadGross * ($percent / 100), 2);
                    $description = "Load {$load->load_number}: {$percent}% of \${$loadGross}";
                } else {
                    $loadAmount = (float) $driver->pay_rate;
                    $description = "Load {$load->load_number}: Flat settlement";
                }

                $totalGross += $loadAmount;

                $settlement->items()->create([
                    'organization_id' => $driver->organization_id,
                    'load_id' => $load->id,
                    'description' => $description,
                    'pay_type' => $driver->pay_type,
                    'quantity' => $miles > 0 ? $miles : 1.00,
                    'rate' => (float) $driver->pay_rate,
                    'amount' => $loadAmount,
                ]);
            }

            // Fallback for flat/hourly weekly driver if no specific loads found
            if ($completedLoads->isEmpty() && in_array($driver->pay_type, ['hourly', 'flat'], true)) {
                $basePay = (float) $driver->pay_rate;
                $totalGross += $basePay;
                $settlement->items()->create([
                    'organization_id' => $driver->organization_id,
                    'load_id' => null,
                    'description' => "Base driver compensation ({$driver->pay_type})",
                    'pay_type' => $driver->pay_type,
                    'quantity' => 1.00,
                    'rate' => $basePay,
                    'amount' => $basePay,
                ]);
            }

            // Add deductions if provided
            $totalDeductions = 0.0;
            foreach ($deductions as $ded) {
                $amount = round((float) ($ded['amount'] ?? 0.0), 2);
                if ($amount > 0) {
                    $totalDeductions += $amount;
                    $settlement->deductions()->create([
                        'organization_id' => $driver->organization_id,
                        'deduction_type' => $ded['deduction_type'] ?? 'fuel_card',
                        'description' => $ded['description'] ?? 'Fuel Card Expense',
                        'amount' => $amount,
                        'reference_number' => $ded['reference_number'] ?? null,
                    ]);
                }
            }

            $netPay = round($totalGross - $totalDeductions, 2);

            $settlement->update([
                'total_miles' => $totalMiles,
                'gross_pay' => $totalGross,
                'total_deductions' => $totalDeductions,
                'net_pay' => $netPay,
            ]);

            // Financial transaction audit (BR-010)
            FinancialTransaction::create([
                'organization_id' => $driver->organization_id,
                'transaction_type' => FinancialTransaction::TYPE_SETTLEMENT_GENERATED,
                'reference_type' => 'settlement',
                'reference_id' => $settlement->id,
                'amount' => $settlement->net_pay,
                'debit_credit' => 'credit', // AP Liability
                'actor_id' => $actor?->id ?? auth()->id(),
                'metadata' => [
                    'settlement_number' => $settlement->settlement_number,
                    'driver_id' => $driver->id,
                    'driver_name' => $driver->full_name,
                ],
            ]);

            $this->auditService->log(
                action: 'settlement.generated',
                auditableType: DriverSettlement::class,
                auditableId: $settlement->id,
                oldValues: null,
                newValues: [
                    'settlement_number' => $settlement->settlement_number,
                    'driver_id' => $driver->id,
                    'net_pay' => $settlement->net_pay,
                ],
                flags: ['financial_action' => true],
                organizationId: $driver->organization_id
            );

            return $settlement;
        });
    }

    /**
     * Approve driver settlement.
     */
    public function approve(DriverSettlement $settlement, User $approver): DriverSettlement
    {
        $settlement->update([
            'status' => DriverSettlement::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $approver->id,
        ]);

        // Financial transaction audit (BR-010)
        FinancialTransaction::create([
            'organization_id' => $settlement->organization_id,
            'transaction_type' => FinancialTransaction::TYPE_SETTLEMENT_APPROVED,
            'reference_type' => 'settlement',
            'reference_id' => $settlement->id,
            'amount' => $settlement->net_pay,
            'debit_credit' => 'credit',
            'actor_id' => $approver->id,
            'metadata' => ['settlement_number' => $settlement->settlement_number],
        ]);

        $this->auditService->log(
            action: 'settlement.approved',
            auditableType: DriverSettlement::class,
            auditableId: $settlement->id,
            oldValues: ['status' => DriverSettlement::STATUS_DRAFT],
            newValues: ['status' => DriverSettlement::STATUS_APPROVED, 'approved_by' => $approver->id],
            flags: ['financial_action' => true],
            organizationId: $settlement->organization_id
        );

        return $settlement;
    }

    /**
     * PRL-02: Finalize settlement as paid.
     */
    public function finalizePayment(DriverSettlement $settlement, string $paymentReference, ?User $actor = null): DriverSettlement
    {
        $settlement->update([
            'status' => DriverSettlement::STATUS_PAID,
            'payment_date' => now()->toDateString(),
            'payment_reference' => $paymentReference,
        ]);

        // Financial transaction audit (BR-010)
        FinancialTransaction::create([
            'organization_id' => $settlement->organization_id,
            'transaction_type' => FinancialTransaction::TYPE_SETTLEMENT_PAID,
            'reference_type' => 'settlement',
            'reference_id' => $settlement->id,
            'amount' => $settlement->net_pay,
            'debit_credit' => 'debit', // Cash disbursement
            'actor_id' => $actor?->id ?? auth()->id(),
            'metadata' => [
                'settlement_number' => $settlement->settlement_number,
                'payment_reference' => $paymentReference,
            ],
        ]);

        $this->auditService->log(
            action: 'settlement.paid',
            auditableType: DriverSettlement::class,
            auditableId: $settlement->id,
            oldValues: ['status' => DriverSettlement::STATUS_APPROVED],
            newValues: ['status' => DriverSettlement::STATUS_PAID, 'payment_reference' => $paymentReference],
            flags: ['financial_action' => true],
            organizationId: $settlement->organization_id
        );

        return $settlement;
    }
}
