<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tax extends Model
{
    protected $fillable = ['code','name','rate_percent','effective_from','effective_to','is_active','notes'];
    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date', 'is_active' => 'boolean', 'rate_percent' => 'decimal:4'];

    public static function rateFor(string $code, $date = null): float
    {
        $date = $date ? \Carbon\Carbon::parse($date)->toDateString() : now()->toDateString();
        $tax = static::where('code', $code)
            ->where('is_active', true)
            ->where('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date))
            ->orderByDesc('effective_from')
            ->first();

        return $tax ? (float) $tax->rate_percent : 0.0;
    }
}
