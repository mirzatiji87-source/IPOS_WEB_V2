<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOutItem extends Model
{
    protected $fillable = ['stock_out_id','item_id','unit_id','qty_unit','qty_base','conversion_factor','serial_numbers'];
    public function stockOut(): BelongsTo { return $this->belongsTo(StockOut::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
