<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $fillable = ['document_number','transaction_date','expected_date','supplier_id','supplier_code','supplier_name','warehouse_id','status','subtotal','discount_amount','tax_amount','grand_total','dp_amount','received_amount','posted_at','note','created_by'];
    protected $casts = ['transaction_date' => 'date', 'expected_date' => 'date', 'posted_at' => 'datetime'];
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseOrderItem::class); }
}
