<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoiceItem extends Model
{
    protected $fillable = ['sales_invoice_id','sales_order_item_id','item_id','item_code','item_name','unit_id','unit_code','warehouse_id','qty_unit','qty_base','conversion_factor','unit_price','discount_percent','discount_amount','tax_rate','tax_amount','line_total','unit_cogs','cogs_amount','returned_qty_base','earn_points','serial_numbers'];
    protected $casts = ['earn_points' => 'boolean'];
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
    public function salesOrderItem(): BelongsTo { return $this->belongsTo(SalesOrderItem::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
