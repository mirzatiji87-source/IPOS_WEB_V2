<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReturn extends Model
{
    protected $fillable = ['document_number','transaction_date','supplier_id','purchase_id','status','posted_at','grand_total','reason','created_by'];
    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseReturnItem::class); }
}
