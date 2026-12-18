<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    protected $fillable = ['document_number','transaction_date','valid_until','customer_id','customer_code','customer_name','warehouse_id','status','subtotal','discount_amount','tax_amount','grand_total','dp_amount','invoiced_amount','posted_at','note','created_by'];
    protected $casts = ['transaction_date' => 'date', 'valid_until' => 'date', 'posted_at' => 'datetime'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function items(): HasMany { return $this->hasMany(SalesOrderItem::class); }
    public function salespeople(): HasMany { return $this->hasMany(SalesOrderSalesperson::class); }
}
