<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesPaymentAllocation extends Model
{
    protected $fillable = ['sales_payment_id','sales_invoice_id','amount'];
    public function salesPayment(): BelongsTo { return $this->belongsTo(SalesPayment::class); }
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
}
