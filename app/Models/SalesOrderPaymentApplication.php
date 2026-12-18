<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderPaymentApplication extends Model
{
    protected $table = 'sales_order_payment_applications';
    protected $fillable = ['sales_order_payment_id','sales_invoice_id','amount','allocation_method'];
    public function salesOrderPayment(): BelongsTo { return $this->belongsTo(SalesOrderPayment::class); }
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
}
