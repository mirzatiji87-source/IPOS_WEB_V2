<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code','barcode','name','type','brand_id','category_id','base_unit_id','purchase_unit_id','sale_unit_id',
        'min_stock','cost_price','sale_price','is_serialized','earn_points','datasheet','image_path','tax_code','is_active',
    ];
    protected $casts = [
        'is_serialized' => 'boolean', 'earn_points' => 'boolean', 'is_active' => 'boolean',
        'min_stock' => 'decimal:4', 'cost_price' => 'decimal:2', 'sale_price' => 'decimal:2',
    ];

    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function baseUnit(): BelongsTo { return $this->belongsTo(Unit::class, 'base_unit_id'); }
    public function purchaseUnit(): BelongsTo { return $this->belongsTo(Unit::class, 'purchase_unit_id'); }
    public function saleUnit(): BelongsTo { return $this->belongsTo(Unit::class, 'sale_unit_id'); }
    public function conversions(): HasMany { return $this->hasMany(UnitConversion::class); }
    public function prices(): HasMany { return $this->hasMany(ItemPrice::class); }
    public function discountTiers(): HasMany { return $this->hasMany(ItemDiscountTier::class); }
    public function discountPeriods(): HasMany { return $this->hasMany(DiscountPeriod::class); }
    public function serialNumbers(): HasMany { return $this->hasMany(SerialNumber::class); }

    public function managesStock(): bool
    {
        return $this->type === 'INV';
    }

    public function conversionFactorToBase(int $unitId): string
    {
        if ($this->base_unit_id === $unitId || $unitId === 0) {
            return '1';
        }
        $conv = $this->conversions()->where('from_unit_id', $unitId)->where('to_unit_id', $this->base_unit_id)->first();
        if ($conv) {
            return (string) $conv->factor;
        }
        // Chain: from -> intermediate -> base (single hop fallback via any conversion to unit)
        $hop = $this->conversions()->where('from_unit_id', $unitId)->first();
        if ($hop && $this->base_unit_id) {
            $second = $this->conversions()->where('from_unit_id', $hop->to_unit_id)->where('to_unit_id', $this->base_unit_id)->first();
            if ($second) {
                return bcmul((string) $hop->factor, (string) $second->factor, 6);
            }
        }
        return '1';
    }

    public function resolvePrice(?int $unitId, string $qtyUnit = '0', ?string $level = null): string
    {
        $q = $this->prices()->where('is_active', true);
        if ($level) {
            $p = (clone $q)->where('level', $level)->when($unitId, fn ($qq) => $qq->where('unit_id', $unitId))->orderByDesc('min_qty')->first();
            if ($p) return (string) $p->price;
        }
        $p = (clone $q)->whereNull('level')->when($unitId, fn ($qq) => $qq->where('unit_id', $unitId))
            ->where(fn ($qq) => $qq->whereNull('min_qty')->orWhere('min_qty', '<=', $qtyUnit))
            ->orderByDesc('min_qty')->first();
        if ($p) return (string) $p->price;
        return (string) ($this->sale_price ?? 0);
    }

    public function tiersDiscountPercent(string $qtyBase): array
    {
        return $this->discountTiers()
            ->where('min_qty', '<=', $qtyBase)
            ->orderBy('sequence')
            ->pluck('discount_percent')
            ->map(fn ($v) => (string) $v)
            ->all();
    }
}
