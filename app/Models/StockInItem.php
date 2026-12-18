<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockInItem extends Model
{
    protected $fillable = ['stock_in_id','item_id','unit_id','qty_unit','qty_base','conversion_factor','unit_cost','serial_numbers'];
    public function stockIn(): BelongsTo { return $this->belongsTo(StockIn::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
