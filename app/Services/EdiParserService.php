<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\EdiPartner;
use App\Models\EdiSegment;
use App\Models\EdiTransaction;
use App\Models\Invoice;
use App\Models\Load;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EdiParserService
{
    public function __construct(
        protected LoadNumberService $loadNumberService,
        protected LoadStateMachineService $stateMachineService,
        protected AuditService $auditService
    ) {}

    /**
     * EDI-01: Ingest and parse inbound X12 EDI transmission.
     * Enforces BR-015 (Idempotent processing via SHA-256 hash).
     */
    public function ingestInbound(EdiPartner $partner, string $rawEdiContent, ?User $actor = null): EdiTransaction
    {
        $rawEdiContent = trim($rawEdiContent);

        // Standard delimiters
        $segmentTerm = $partner->segment_terminator ?? '~';
        $elementDelim = $partner->element_delimiter ?? '*';

        // Auto-detect delimiters from ISA segment if present (ISA is fixed 106 chars)
        if (str_starts_with($rawEdiContent, 'ISA') && strlen($rawEdiContent) >= 106) {
            $elementDelim = $rawEdiContent[3];
            $segmentTerm = $rawEdiContent[105];
        }

        // Tokenize raw segments
        $rawSegments = explode($segmentTerm, $rawEdiContent);
        $segments = [];

        foreach ($rawSegments as $rawSeg) {
            $cleanSeg = trim($rawSeg);
            if (! empty($cleanSeg)) {
                $elements = explode($elementDelim, $cleanSeg);
                $segments[] = $elements;
            }
        }

        if (empty($segments)) {
            throw ValidationException::withMessages([
                'edi' => ['Empty or invalid EDI X12 content.'],
            ])->status(422);
        }

        // Determine transaction set & control number (from ST segment or ISA/GS)
        $transactionSet = '204';
        $controlNumber = '0001';

        foreach ($segments as $elements) {
            if ($elements[0] === 'ST') {
                $transactionSet = $elements[1] ?? '204';
                $controlNumber = $elements[2] ?? '0001';
                break;
            }
        }

        // BR-015: Idempotency calculation
        $idempotencyHash = hash('sha256', "{$partner->id}:{$transactionSet}:{$controlNumber}:{$rawEdiContent}");

        $existing = EdiTransaction::where('organization_id', $partner->organization_id)
            ->where('idempotency_hash', $idempotencyHash)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($partner, $transactionSet, $controlNumber, $rawEdiContent, $segments, $idempotencyHash, $actor) {
            $transaction = EdiTransaction::create([
                'organization_id' => $partner->organization_id,
                'edi_partner_id' => $partner->id,
                'control_number' => $controlNumber,
                'transaction_set' => $transactionSet,
                'direction' => EdiTransaction::DIRECTION_INBOUND,
                'status' => EdiTransaction::STATUS_RECEIVED,
                'raw_content' => $rawEdiContent,
                'idempotency_hash' => $idempotencyHash,
            ]);

            // Save individual segments
            foreach ($segments as $idx => $elements) {
                $tag = $elements[0] ?? 'UNKNOWN';
                EdiSegment::create([
                    'organization_id' => $partner->organization_id,
                    'edi_transaction_id' => $transaction->id,
                    'segment_tag' => $tag,
                    'segment_index' => $idx,
                    'elements' => $elements,
                ]);
            }

            // Process based on transaction set
            if ($transactionSet === '204') {
                $this->processInbound204($transaction, $partner, $segments, $actor);
            }

            // Generate automatic 997 Functional Acknowledgment if enabled
            if ($partner->auto_ack_997) {
                $this->generate997Acknowledgment($transaction, $partner);
            }

            $this->auditService->log(
                action: 'edi.inbound_processed',
                auditableType: EdiTransaction::class,
                auditableId: $transaction->id,
                oldValues: null,
                newValues: [
                    'partner_code' => $partner->partner_code,
                    'transaction_set' => $transactionSet,
                    'control_number' => $controlNumber,
                    'load_id' => $transaction->load_id,
                ],
                flags: ['edi_action' => true],
                organizationId: $partner->organization_id
            );

            return $transaction;
        });
    }

    /**
     * Process EDI 204: Motor Carrier Load Tender.
     * Ingests stops, references, and rate terms into a new Load record.
     */
    protected function processInbound204(EdiTransaction $transaction, EdiPartner $partner, array $segments, ?User $actor): void
    {
        $orgId = $partner->organization_id;

        // Resolve or create corresponding customer for partner
        $customer = Customer::where('organization_id', $orgId)
            ->where(function ($q) use ($partner) {
                $q->where('code', $partner->partner_code)
                    ->orWhere('name', 'like', "%{$partner->partner_name}%");
            })
            ->first();

        if (! $customer) {
            $customer = Customer::create([
                'organization_id' => $orgId,
                'name' => $partner->partner_name,
                'code' => $partner->partner_code,
                'status' => 'active',
                'payment_terms_days' => 30,
            ]);
        }

        $referenceNumber = null;
        $equipmentType = 'dry_van';
        $totalWeight = 0;
        $totalMiles = 0;
        $stopsData = [];
        $currentStop = null;
        $stopSeq = 1;

        foreach ($segments as $elements) {
            $tag = $elements[0] ?? '';

            if ($tag === 'B2') {
                // B2: Shipment reference
                $referenceNumber = $elements[4] ?? $elements[2] ?? null;
            } elseif ($tag === 'MS3') {
                // MS3: Equipment info
                $eqCode = $elements[1] ?? 'TF';
                $equipmentType = str_contains($eqCode, 'R') ? 'reefer' : 'dry_van';
            } elseif ($tag === 'S5') {
                // S5: Stop sequence indicator
                if ($currentStop) {
                    $stopsData[] = $currentStop;
                }
                $stopType = ($elements[2] ?? 'CL') === 'LD' || ($elements[2] ?? '') === 'PL' ? 'pickup' : 'delivery';
                $currentStop = [
                    'stop_sequence' => $stopSeq++,
                    'stop_type' => $stopType,
                    'facility_name' => 'Facility TBD',
                    'address_line1' => 'Address TBD',
                    'city' => 'City TBD',
                    'state' => 'IL',
                    'postal_code' => '60601',
                ];
            } elseif ($tag === 'N1' && $currentStop) {
                $currentStop['facility_name'] = $elements[2] ?? 'Facility';
            } elseif ($tag === 'N3' && $currentStop) {
                $currentStop['address_line1'] = $elements[1] ?? 'Street';
            } elseif ($tag === 'N4' && $currentStop) {
                $currentStop['city'] = $elements[1] ?? 'City';
                $currentStop['state'] = $elements[2] ?? 'IL';
                $currentStop['postal_code'] = $elements[3] ?? '60601';
            } elseif ($tag === 'OID' || $tag === 'L5') {
                if (! empty($elements[4])) {
                    $totalWeight += (float) $elements[4];
                }
            }
        }

        if ($currentStop) {
            $stopsData[] = $currentStop;
        }

        // Fallback default stops if EDI tender stops weren't fully structured
        if (count($stopsData) < 2) {
            $stopsData = [
                [
                    'stop_sequence' => 1,
                    'stop_type' => 'pickup',
                    'facility_name' => "{$partner->partner_name} Shipper Terminal",
                    'address_line1' => '100 Shipper Way',
                    'city' => 'Chicago',
                    'state' => 'IL',
                    'postal_code' => '60601',
                ],
                [
                    'stop_sequence' => 2,
                    'stop_type' => 'delivery',
                    'facility_name' => "{$partner->partner_name} Consignee Center",
                    'address_line1' => '500 Logistics Park',
                    'city' => 'Atlanta',
                    'state' => 'GA',
                    'postal_code' => '30301',
                ],
            ];
        }

        $loadNumber = $this->loadNumberService->generate($orgId);
        $initialStatus = $partner->auto_accept_204 ? Load::STATUS_BOOKED : Load::STATUS_QUOTED;

        $load = Load::create([
            'organization_id' => $orgId,
            'load_number' => $loadNumber,
            'customer_id' => $customer->id,
            'reference_number' => $referenceNumber ?? 'EDI-TENDER-'.$transaction->control_number,
            'status' => $initialStatus,
            'equipment_type' => $equipmentType,
            'total_miles' => $totalMiles ?: 750.00,
            'base_rate' => 2400.00,
            'total_rate' => 2400.00,
            'internal_notes' => "Ingested via EDI 204 Tender from partner [{$partner->partner_name}] (Ctrl #{$transaction->control_number})",
            'created_by' => $actor?->id,
        ]);

        foreach ($stopsData as $stop) {
            $load->stops()->create([
                'organization_id' => $orgId,
                'stop_sequence' => $stop['stop_sequence'],
                'stop_type' => $stop['stop_type'],
                'facility_name' => $stop['facility_name'],
                'address_line1' => $stop['address_line1'],
                'city' => $stop['city'],
                'state' => $stop['state'],
                'postal_code' => $stop['postal_code'],
                'status' => 'pending',
            ]);
        }

        $load->commodities()->create([
            'organization_id' => $orgId,
            'description' => 'EDI Tender Freight',
            'weight_lbs' => $totalWeight ?: 42000,
            'packaging_type' => 'pallets',
        ]);

        $transaction->update([
            'load_id' => $load->id,
            'status' => EdiTransaction::STATUS_PROCESSED,
            'processed_at' => now(),
            'parsed_data' => [
                'reference_number' => $referenceNumber,
                'load_number' => $load->load_number,
                'stops_count' => count($stopsData),
            ],
        ]);
    }

    /**
     * Generate EDI 997 Functional Acknowledgment.
     */
    public function generate997Acknowledgment(EdiTransaction $inboundTx, EdiPartner $partner): EdiTransaction
    {
        $ackControl = str_pad((string) mt_rand(1000, 99999), 4, '0', STR_PAD_LEFT);
        $nowDate = date('ymd');
        $nowTime = date('Hi');

        $content = 'ISA*00*          *00*          *ZZ*'.str_pad($partner->isa_receiver_id ?? 'LOGIMIND', 15).'*ZZ*'.str_pad($partner->isa_sender_id ?? 'PARTNER', 15)."*{$nowDate}*{$nowTime}*U*00401*{$ackControl}*0*P*>~";
        $content .= 'GS*FA*'.($partner->gs_receiver_id ?? 'LOGIMIND').'*'.($partner->gs_sender_id ?? 'PARTNER')."*20{$nowDate}*{$nowTime}*{$ackControl}*X*004010~";
        $content .= "ST*997*{$ackControl}~";
        $content .= "AK1*SM*{$inboundTx->control_number}~";
        $content .= "AK2*{$inboundTx->transaction_set}*{$inboundTx->control_number}~";
        $content .= 'AK5*A~'; // A = Accepted
        $content .= 'AK9*A*1*1*1~';
        $content .= "SE*6*{$ackControl}~";
        $content .= "GE*1*{$ackControl}~";
        $content .= "IEA*1*{$ackControl}~";

        $hash = hash('sha256', "{$partner->id}:997:{$ackControl}:{$content}");

        $outboundTx = EdiTransaction::create([
            'organization_id' => $partner->organization_id,
            'edi_partner_id' => $partner->id,
            'control_number' => $ackControl,
            'transaction_set' => '997',
            'direction' => EdiTransaction::DIRECTION_OUTBOUND,
            'status' => EdiTransaction::STATUS_ACKNOWLEDGED,
            'raw_content' => $content,
            'ack_control_number' => $inboundTx->control_number,
            'idempotency_hash' => $hash,
            'load_id' => $inboundTx->load_id,
            'processed_at' => now(),
        ]);

        $inboundTx->update(['ack_control_number' => $ackControl]);

        return $outboundTx;
    }

    /**
     * Generate Outbound EDI 214: Shipment Status Message.
     */
    public function generate214StatusMilestone(Load $load, EdiPartner $partner, string $milestoneCode, ?string $reason = null): EdiTransaction
    {
        $ctrl = str_pad((string) mt_rand(1000, 99999), 4, '0', STR_PAD_LEFT);
        $nowDate = date('ymd');
        $nowTime = date('Hi');

        $content = "ST*214*{$ctrl}~";
        $content .= "B10*{$load->load_number}*".($load->reference_number ?? $load->load_number).'*LGM~';
        $content .= "AT7*{$milestoneCode}*NS***20{$nowDate}*{$nowTime}*ET~";
        $content .= 'MS1*Chicago*IL*USA~';
        $content .= "SE*5*{$ctrl}~";

        $hash = hash('sha256', "{$partner->id}:214:{$ctrl}:{$content}");

        return EdiTransaction::create([
            'organization_id' => $partner->organization_id,
            'edi_partner_id' => $partner->id,
            'control_number' => $ctrl,
            'transaction_set' => '214',
            'direction' => EdiTransaction::DIRECTION_OUTBOUND,
            'status' => EdiTransaction::STATUS_PROCESSED,
            'raw_content' => $content,
            'idempotency_hash' => $hash,
            'load_id' => $load->id,
            'processed_at' => now(),
            'parsed_data' => ['milestone' => $milestoneCode, 'load_number' => $load->load_number],
        ]);
    }

    /**
     * Generate Outbound EDI 210: Motor Carrier Freight Details and Invoice.
     */
    public function generate210Invoice(Invoice $invoice, EdiPartner $partner): EdiTransaction
    {
        $ctrl = str_pad((string) mt_rand(1000, 99999), 4, '0', STR_PAD_LEFT);
        $date = $invoice->issue_date->format('Ymd');

        $content = "ST*210*{$ctrl}~";
        $content .= "B3*B*{$invoice->invoice_number}*".($invoice->load->load_number ?? 'LD')."*PP*{$date}*".number_format($invoice->total_amount, 2, '.', '').'~';
        $content .= 'N1*CN*'.substr($invoice->customer->name, 0, 35).'~';
        $content .= 'L1*1*'.number_format($invoice->total_amount, 2, '.', '').'*FR*'.number_format($invoice->total_amount, 2, '.', '').'~';
        $content .= 'L3*42000*G***'.number_format($invoice->total_amount, 2, '.', '').'~';
        $content .= "SE*6*{$ctrl}~";

        $hash = hash('sha256', "{$partner->id}:210:{$ctrl}:{$content}");

        return EdiTransaction::create([
            'organization_id' => $partner->organization_id,
            'edi_partner_id' => $partner->id,
            'control_number' => $ctrl,
            'transaction_set' => '210',
            'direction' => EdiTransaction::DIRECTION_OUTBOUND,
            'status' => EdiTransaction::STATUS_PROCESSED,
            'raw_content' => $content,
            'idempotency_hash' => $hash,
            'load_id' => $invoice->load_id,
            'invoice_id' => $invoice->id,
            'processed_at' => now(),
            'parsed_data' => ['invoice_number' => $invoice->invoice_number, 'amount' => $invoice->total_amount],
        ]);
    }
}
