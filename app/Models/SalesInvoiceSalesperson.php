<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesInvoiceSalesperson extends Model
{
    protected $fillable = ['sales_invoice_id','salesperson_id','slot','commission_amount'];
    public function salesInvoice(): BelongsTo { return $this->belongsTo(SalesInvoice::class); }
    public function salesperson(): BelongsTo { return $this->belongsTo(Salesperson::class); }
}
