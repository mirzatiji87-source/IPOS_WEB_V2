<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Decimal helpers. All money/qty math uses bcmath strings.
 */
class Money
{
    public static function add(string $a, string $b, int $scale = 2): string { return bcadd($a, $b, $scale); }
    public static function sub(string $a, string $b, int $scale = 2): string { return bcsub($a, $b, $scale); }
    public static function mul(string $a, string $b, int $scale = 2): string { return bcmul($a, $b, $scale); }
    public static function div(string $a, string $b, int $scale = 4): string
    {
        if (bccomp($b, '0', 6) === 0) return '0';
        return bcdiv($a, $b, $scale);
    }
    public static function cmp(string $a, string $b, int $scale = 2): int { return bccomp($a, $b, $scale); }
    public static function zero(int $scale = 2): string { return $scale === 2 ? '0.00' : '0.' . str_repeat('0', $scale); }

    /** Apply sequential multi-discount: 10+5+2 means *0.90 *0.95 *0.98 */
    public static function applyPercentChain(string $amount, array $percents): string
    {
        $result = $amount;
        foreach ($percents as $p) {
            $factor = bcdiv(bcsub('100', (string) $p, 4), '100', 6);
            $result = bcmul($result, $factor, 2);
        }
        return $result;
    }

    public static function applyPercent(string $amount, string $percent, int $scale = 2): string
    {
        return bcmul($amount, bcdiv($percent, '100', 6), $scale);
    }
}
