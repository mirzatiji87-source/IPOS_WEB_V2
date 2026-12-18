<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderSalesperson extends Model
{
    protected $fillable = ['sales_order_id','salesperson_id','slot'];
    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class); }
    public function salesperson(): BelongsTo { return $this->belongsTo(Salesperson::class); }
}
