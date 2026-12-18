<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountPeriod extends Model
{
    protected $fillable = ['item_id','start_date','end_date','discount_percent','is_active'];
    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean', 'discount_percent' => 'decimal:4'];
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}
