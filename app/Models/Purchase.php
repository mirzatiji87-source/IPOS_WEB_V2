<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = ['document_number','transaction_date','due_date','supplier_id','supplier_code','supplier_name','purchase_order_id','warehouse_id','invoice_number','status','posted_at','subtotal','discount_amount','tax_code','tax_rate','tax_amount','grand_total','paid_amount','payment_status','note','created_by'];
    protected $casts = ['transaction_date' => 'date', 'due_date' => 'date', 'posted_at' => 'datetime'];
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseItem::class); }
    public function outstanding(): string
    {
        return bcsub((string) $this->grand_total, (string) $this->paid_amount, 2);
    }
}
