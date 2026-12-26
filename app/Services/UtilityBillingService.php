<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\MeterReading;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UtilityBillingService
{
    /**
     * Calculate utility cost using either flat or tiered rate.
     */
    public function calculateCost(float $usage, float $flatRate, string $rateType, string $utility): float
    {
        if ($usage <= 0) {
            return 0.00;
        }

        if ($rateType === 'tiered') {
            $tiers = config("rental.tiers.{$utility}", []);
            if (! empty($tiers)) {
                return $this->calculateTieredCost($usage, $tiers);
            }
        }

        return round($usage * $flatRate, 2);
    }

    /**
     * Progressive tiered pricing calculation.
     *
     * @param  array<int, array{up_to: int|float|null, rate: float}>  $tiers
     */
    public function calculateTieredCost(float $usage, array $tiers): float
    {
        $remaining = $usage;
        $previousLimit = 0.0;
        $total = 0.0;

        foreach ($tiers as $tier) {
            if ($remaining <= 0) {
                break;
            }

            $limit = $tier['up_to'];
            $rate = (float) $tier['rate'];

            if ($limit === null) {
                $total += $remaining * $rate;
                $remaining = 0;
            } else {
                $bandSize = max(0, (float) $limit - $previousLimit);
                $unitsInBand = min($remaining, $bandSize);
                $total += $unitsInBand * $rate;
                $remaining -= $unitsInBand;
                $previousLimit = (float) $limit;
            }
        }

        return round($total, 2);
    }

    /**
     * Generate (or update if unpaid) an invoice from a meter reading.
     */
    public function generateInvoiceFromReading(MeterReading $reading, ?string $dueDate = null): ?Invoice
    {
        $reading->loadMissing(['room.building', 'contract.tenant']);

        $contract = $reading->contract ?? $reading->room->activeContract;
        if (! $contract) {
            return null;
        }

        $building = $reading->room->building;

        $electricityCost = $this->calculateCost(
            (float) $reading->electricity_usage,
            (float) $building->default_electricity_rate,
            $building->electricity_rate_type,
            'electricity'
        );

        $waterCost = $this->calculateCost(
            (float) $reading->water_usage,
            (float) $building->default_water_rate,
            $building->water_rate_type,
            'water'
        );

        $roomRent = (float) $contract->monthly_rent;
        $extraServices = (float) $contract->extra_service_fee;
        $totalAmount = round($roomRent + $electricityCost + $waterCost + $extraServices, 2);

        $due = $dueDate
            ? Carbon::parse($dueDate)->toDateString()
            : Carbon::createFromFormat('Y-m', $reading->billing_month)->startOfMonth()->addDays(6)->toDateString();

        return DB::transaction(function () use ($reading, $contract, $roomRent, $electricityCost, $waterCost, $extraServices, $totalAmount, $due) {
            $existing = Invoice::where('contract_id', $contract->id)
                ->where('billing_month', $reading->billing_month)
                ->first();

            if ($existing) {
                if ($existing->status === 'paid') {
                    return $existing;
                }

                $existing->update([
                    'meter_reading_id' => $reading->id,
                    'room_rent' => $roomRent,
                    'electricity_cost' => $electricityCost,
                    'water_cost' => $waterCost,
                    'extra_services' => $extraServices,
                    'total_amount' => $totalAmount,
                    'due_date' => $due,
                ]);

                $existing->refreshPaymentStatus();

                return $existing;
            }

            $monthSlug = str_replace('-', '', $reading->billing_month);
            $sequence = Invoice::where('billing_month', $reading->billing_month)->count() + 1;
            $invoiceNo = sprintf('INV-%s-%03d', $monthSlug, $sequence);

            while (Invoice::where('invoice_no', $invoiceNo)->exists()) {
                $sequence++;
                $invoiceNo = sprintf('INV-%s-%03d', $monthSlug, $sequence);
            }

            return Invoice::create([
                'invoice_no' => $invoiceNo,
                'contract_id' => $contract->id,
                'room_id' => $reading->room_id,
                'tenant_id' => $contract->tenant_id,
                'meter_reading_id' => $reading->id,
                'billing_month' => $reading->billing_month,
                'room_rent' => $roomRent,
                'electricity_cost' => $electricityCost,
                'water_cost' => $waterCost,
                'extra_services' => $extraServices,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'due_date' => $due,
                'status' => 'unpaid',
            ]);
        });
    }

    /**
     * Bulk generate invoices for all meter readings in a billing month.
     *
     * @return array{created: int, updated: int, skipped: int}
     */
    public function generateBulkInvoices(string $billingMonth, ?string $dueDate = null): array
    {
        $readings = MeterReading::with(['room.building', 'contract'])
            ->where('billing_month', $billingMonth)
            ->get();

        $summary = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        foreach ($readings as $reading) {
            $contract = $reading->contract ?? $reading->room->activeContract;
            if (! $contract) {
                $summary['skipped']++;
                continue;
            }

            $existed = Invoice::where('contract_id', $contract->id)
                ->where('billing_month', $billingMonth)
                ->exists();

            $invoice = $this->generateInvoiceFromReading($reading, $dueDate);

            if (! $invoice) {
                $summary['skipped']++;
            } elseif ($existed) {
                $summary['updated']++;
            } else {
                $summary['created']++;
            }
        }

        return $summary;
    }
}
