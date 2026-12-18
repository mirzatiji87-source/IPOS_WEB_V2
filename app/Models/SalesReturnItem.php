<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model
{
    protected $fillable = ['sales_return_id','sales_invoice_item_id','item_id','unit_id','qty_unit','qty_base','conversion_factor','unit_price','unit_cogs','line_total','serial_numbers'];
    public function salesReturn(): BelongsTo { return $this->belongsTo(SalesReturn::class); }
    public function salesInvoiceItem(): BelongsTo { return $this->belongsTo(SalesInvoiceItem::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
