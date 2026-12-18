<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerCreditAllocation extends Model
{
    protected $fillable = ['customer_credit_id','sales_invoice_id','amount'];
    public function customerCredit(): BelongsTo { return $this->belongsTo(CustomerCredit::class); }
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
}
