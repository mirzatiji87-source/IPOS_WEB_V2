<?php
namespace App\Services;

use App\Models\PointSetting;
use App\Models\PointTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PointService
{
    public function earn(int $customerId, string $points, string $sourceType, int $sourceId, ?string $idempotencyKey = null, ?string $note = null): ?PointTransaction
    {
        $setting = PointSetting::current();
        if (!$setting->earn_enabled || !$setting->earn_per_amount || bccomp((string) $setting->earn_per_amount, '0', 4) <= 0) {
            return null; // BLOCKED until spec: no invented ratio
        }
        if (bccomp($points, '0', 2) <= 0) return null;

        return DB::transaction(function () use ($customerId, $points, $sourceType, $sourceId, $idempotencyKey, $note) {
            if ($idempotencyKey) {
                $ex = PointTransaction::where('idempotency_key', $idempotencyKey)->first();
                if ($ex) return $ex;
            }
            $customer = \App\Models\Customer::whereKey($customerId)->lockForUpdate()->firstOrFail();
            $after = bcadd((string) $customer->point_balance, $points, 2);
            $customer->update(['point_balance' => $after]);
            return PointTransaction::create([
                'customer_id' => $customerId, 'type' => 'earn', 'points' => $points, 'balance_after' => $after,
                'source_type' => $sourceType, 'source_id' => $sourceId, 'idempotency_key' => $idempotencyKey, 'note' => $note,
            ]);
        });
    }

    public function redeem(int $customerId, string $points, string $sourceType, int $sourceId, ?string $idempotencyKey = null): PointTransaction
    {
        $setting = PointSetting::current();
        if (!$setting->redeem_value_per_point || bccomp((string) $setting->redeem_value_per_point, '0', 2) <= 0) {
            throw ValidationException::withMessages(['point' => 'Nilai tukar point belum diatur (BLOCKED). Penukaran ditolak.']);
        }
        return DB::transaction(function () use ($customerId, $points, $sourceType, $sourceId, $idempotencyKey) {
            if ($idempotencyKey) {
                $ex = PointTransaction::where('idempotency_key', $idempotencyKey)->first();
                if ($ex) return $ex;
            }
            $customer = \App\Models\Customer::whereKey($customerId)->lockForUpdate()->firstOrFail();
            if (bccomp((string) $customer->point_balance, $points, 2) < 0) {
                throw ValidationException::withMessages(['point' => 'Saldo point tidak mencukupi.']);
            }
            $after = bcsub((string) $customer->point_balance, $points, 2);
            $customer->update(['point_balance' => $after]);
            return PointTransaction::create([
                'customer_id' => $customerId, 'type' => 'redeem', 'points' => bcmul($points, '-1', 2), 'balance_after' => $after,
                'source_type' => $sourceType, 'source_id' => $sourceId, 'idempotency_key' => $idempotencyKey,
            ]);
        });
    }

    public function reverseEarn(int $customerId, string $points, string $sourceType, int $sourceId, ?string $idempotencyKey = null): ?PointTransaction
    {
        return DB::transaction(function () use ($customerId, $points, $sourceType, $sourceId, $idempotencyKey) {
            if ($idempotencyKey) {
                $ex = PointTransaction::where('idempotency_key', $idempotencyKey)->first();
                if ($ex) return $ex;
            }
            $customer = \App\Models\Customer::whereKey($customerId)->lockForUpdate()->firstOrFail();
            $after = bcsub((string) $customer->point_balance, $points, 2);
            if (bccomp($after, '0', 2) < 0) $after = '0.00';
            $customer->update(['point_balance' => $after]);
            return PointTransaction::create([
                'customer_id' => $customerId, 'type' => 'reverse', 'points' => bcmul($points, '-1', 2), 'balance_after' => $after,
                'source_type' => $sourceType, 'source_id' => $sourceId, 'idempotency_key' => $idempotencyKey,
            ]);
        });
    }

    public function calculateEarn(string $eligibleAmount): ?string
    {
        $setting = PointSetting::current();
        if (!$setting->earn_enabled || !$setting->earn_per_amount || !$setting->earn_amount_basis) return null;
        if (bccomp((string) $setting->earn_amount_basis, '0', 2) <= 0) return null;
        // points = floor(eligible / basis) * per_amount — only when configured by owner
        $units = bcdiv($eligibleAmount, (string) $setting->earn_amount_basis, 0);
        return bcmul($units, (string) $setting->earn_per_amount, 2);
    }

    public function redeemValue(string $points): ?string
    {
        $setting = PointSetting::current();
        if (!$setting->redeem_value_per_point) return null;
        return bcmul($points, (string) $setting->redeem_value_per_point, 2);
    }
}
