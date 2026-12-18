<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesReturn extends Model
{
    protected $fillable = ['document_number','transaction_date','customer_id','sales_invoice_id','refund_method','status','posted_at','grand_total','reason','created_by'];
    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
    public function items(): HasMany { return $this->hasMany(SalesReturnItem::class); }
}
