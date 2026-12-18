<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends Model
{
    protected $fillable = ['document_number','transaction_date','due_date','customer_id','customer_code','customer_name','sales_order_id','warehouse_id','channel','status','posted_at','subtotal','discount_amount','tax_code','tax_rate','tax_amount','grand_total','paid_amount','dp_applied_amount','credit_applied_amount','outstanding','payment_status','points_redeemed','points_earned','cogs_amount','note','created_by','idempotency_key'];
    protected $casts = ['transaction_date' => 'date', 'due_date' => 'date', 'posted_at' => 'datetime'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function items(): HasMany { return $this->hasMany(SalesInvoiceItem::class); }
    public function salespeople(): HasMany { return $this->hasMany(SalesInvoiceSalesperson::class); }
    public function directPayments(): HasMany { return $this->hasMany(SalesInvoicePayment::class); }

    public function recalcOutstanding(): void
    {
        $this->outstanding = bcsub(bcsub((string) $this->grand_total, (string) $this->paid_amount, 2), bcadd((string) $this->dp_applied_amount, (string) $this->credit_applied_amount, 2), 2);
        if (bccomp($this->outstanding, '0', 2) <= 0) {
            $this->outstanding = '0.00';
            $this->payment_status = 'paid';
        } elseif (bccomp((string) $this->paid_amount, '0', 2) > 0) {
            $this->payment_status = 'partial';
        } elseif (bccomp((string) $this->dp_applied_amount, '0', 2) > 0 || bccomp((string) $this->credit_applied_amount, '0', 2) > 0) {
            $this->payment_status = 'partial';
            if (bccomp((string) $this->outstanding, '0', 2) > 0 && (float) $this->paid_amount == 0.0) {
                $this->payment_status = 'dp_only';
            }
        } else {
            $this->payment_status = 'unpaid';
        }
        $this->save();
    }
}
