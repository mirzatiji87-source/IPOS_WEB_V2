<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','name','customer_group_id','phone','email','address','npwp','credit_limit','opening_balance','point_balance','default_salesperson_id','is_active'];
    protected $casts = ['is_active' => 'boolean', 'credit_limit' => 'decimal:2', 'opening_balance' => 'decimal:2', 'point_balance' => 'decimal:2'];

    public function group(): BelongsTo { return $this->belongsTo(CustomerGroup::class, 'customer_group_id'); }
    public function defaultSalesperson(): BelongsTo { return $this->belongsTo(Salesperson::class, 'default_salesperson_id'); }

    public function outstandingBalance(): string
    {
        $invoiced = SalesInvoice::where('customer_id', $this->id)->where('status', 'posted')->sum('grand_total');
        $paid = SalesPaymentAllocation::whereHas('salesPayment', fn ($q) => $q->where('customer_id', $this->id)->where('status', 'posted'))
            ->sum('sales_payment_allocations.amount');
        $returns = SalesReturn::where('customer_id', $this->id)->where('status', 'posted')->sum('grand_total');
        $dpApplied = SalesInvoice::where('customer_id', $this->id)->where('status', 'posted')->sum('dp_applied_amount');
        $creditApplied = SalesInvoice::where('customer_id', $this->id)->where('status', 'posted')->sum('credit_applied_amount');
        $base = bcadd((string) $invoiced, (string) $this->opening_balance, 2);
        $settle = bcadd(bcadd((string) $paid, (string) $returns, 2), bcadd((string) $dpApplied, (string) $creditApplied, 2), 2);
        return bcsub($base, $settle, 2);
    }
}
