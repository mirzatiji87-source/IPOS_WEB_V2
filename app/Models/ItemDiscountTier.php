<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemDiscountTier extends Model
{
    protected $fillable = ['item_id','min_qty','discount_percent','sequence'];
    protected $casts = ['discount_percent' => 'decimal:4', 'min_qty' => 'decimal:4'];
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
