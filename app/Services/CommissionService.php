<?php
namespace App\Services;

/**
 * Commission calculation is config-driven. If owner config is absent or incomplete,
 * no commission is computed (returns null) and no unsupported formula is invented.
 *
 * Supported config schema (per Salesperson::commission_config):
 *   basis: revenue_excl_tax | revenue_incl_tax
 *   rate_percent: numeric percent applied to the basis
 *   share_percent: numeric percent for single-salesperson invoices (default 100)
 *   shares: {"<salesperson_id>": "<percent>"} required when multiple salespeople exist
 */
class CommissionService
{
    public function calculate(array $salespersonIds, string $grandTotal, string $netExclTax, ?array $config, ?int $salespersonId = null): ?string
    {
        if (!$config || empty($config['basis']) || !isset($config['rate_percent'])) {
            return null;
        }
        $basis = $config['basis'];
        if ($basis === 'revenue_excl_tax') {
            $base = $netExclTax;
        } elseif ($basis === 'revenue_incl_tax') {
            $base = $grandTotal;
        } else {
            return null;
        }
        if (!is_numeric($config['rate_percent']) || (float) $config['rate_percent'] < 0) {
            return null;
        }
        $count = count($salespersonIds);
        if ($count > 1) {
            $shares = $config['shares'] ?? null;
            if (!is_array($shares) || $salespersonId === null) {
                return null;
            }
            $share = $shares[$salespersonId] ?? $shares[(string) $salespersonId] ?? null;
            if ($share === null || !is_numeric($share)) {
                return null;
            }
        } else {
            $share = $config['share_percent'] ?? '100';
            if (!is_numeric($share)) return null;
        }
        if (bccomp((string) $share, '0', 4) <= 0 || bccomp((string) $share, '100', 4) > 0) {
            return null;
        }
        $baseShare = Money::applyPercent($base, (string) $share);
        return Money::applyPercent($baseShare, (string) $config['rate_percent']);
    }
}
