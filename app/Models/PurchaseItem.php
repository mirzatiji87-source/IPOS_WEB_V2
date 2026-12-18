<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    protected $fillable = ['purchase_id','purchase_order_item_id','item_id','item_code','item_name','unit_id','unit_code','warehouse_id','qty_unit','qty_base','conversion_factor','unit_price','discount_percent','tax_amount','line_total','unit_cost','returned_qty_base','serial_numbers'];
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
