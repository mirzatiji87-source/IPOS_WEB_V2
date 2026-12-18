<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','name','contact_person','phone','email','address','npwp','credit_limit','payment_term_days','opening_balance','is_active'];
    protected $casts = ['is_active' => 'boolean', 'credit_limit' => 'decimal:2', 'opening_balance' => 'decimal:2'];

    public function outstandingBalance(): string
    {
        $posted = '0.00';
        foreach (Purchase::where('supplier_id', $this->id)->where('status', 'posted')->pluck('grand_total') as $v) {
            $posted = bcadd($posted, (string) $v, 2);
        }
        $paid = '0.00';
        $allocations = SupplierPaymentAllocation::whereHas('supplierPayment', fn ($q) => $q->where('supplier_id', $this->id)->where('status', 'posted'))->pluck('amount');
        foreach ($allocations as $v) {
            $paid = bcadd($paid, (string) $v, 2);
        }
        $returns = '0.00';
        foreach (PurchaseReturn::where('supplier_id', $this->id)->where('status', 'posted')->pluck('grand_total') as $v) {
            $returns = bcadd($returns, (string) $v, 2);
        }
        return bcsub(bcadd($posted, (string) $this->opening_balance, 2), bcadd($paid, $returns, 2), 2);
    }
}
