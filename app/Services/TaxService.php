<?php
namespace App\Services;

/**
 * Tax snapshot + Coretax adapter.
 * BLOCKED: tidak mengarang format XML / rumus PPN. Adapter hanya interface.
 */
interface TaxExportAdapterInterface
{
    /** @return string file content or throws RuntimeException when BLOCKED */
    public function export(array $invoices): string;
}

class BlockedTaxExportAdapter implements TaxExportAdapterInterface
{
    public function export(array $invoices): string
    {
        throw new \RuntimeException('BLOCKED: Spesifikasi resmi ekspor XML Coretax belum tersedia. Jangan generate XML karangan.');
    }
}

class TaxService
{
    public function snapshot(string $taxCode, string $date, string $amountInclOrExcl, bool $amountIsInclusive = false): array
    {
        // Configurable rates from taxes table with effective dates.
        // No invented formula: if amountIsInclusive false -> tax = amount * rate
        // Caller must declare basis explicitly. Default basis PROJECT_DESIGN documented in costing-policy.
        $rate = \App\Models\Tax::rateFor($taxCode, $date);
        if ($amountIsInclusive) {
            // tax = amount * rate/(100+rate)
            $divisor = bcadd('100', (string) $rate, 4);
            $tax = bccomp($divisor, '0', 4) === 0 ? '0.00' : bcmul($amountInclOrExcl, bcdiv((string) $rate, $divisor, 6), 2);
            $dpp = bcsub($amountInclOrExcl, $tax, 2);
        } else {
            $tax = Money::applyPercent($amountInclOrExcl, (string) $rate, 2);
            $dpp = $amountInclOrExcl;
        }
        return ['tax_code' => $taxCode, 'rate_percent' => (string) $rate, 'dpp' => $dpp, 'tax_amount' => $tax, 'basis' => $amountIsInclusive ? 'inclusive' : 'exclusive', 'snapshot_at' => now()->toDateTimeString()];
    }
}
