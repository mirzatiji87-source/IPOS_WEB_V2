<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoicePayment extends Model
{
    protected $fillable = ['sales_invoice_id','method','bank_id','reference','amount'];
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
    public function bank(): BelongsTo { return $this->belongsTo(Bank::class); }
}
