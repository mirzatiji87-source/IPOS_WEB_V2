<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarehouseTransfer extends Model
{
    protected $fillable = ['document_number','transaction_date','from_warehouse_id','to_warehouse_id','status','posted_at','posted_by','note','created_by'];
    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];
    public function fromWarehouse(): BelongsTo { return $this->belongsTo(Warehouse::class, 'from_warehouse_id'); }
    public function toWarehouse(): BelongsTo { return $this->belongsTo(Warehouse::class, 'to_warehouse_id'); }
    public function items(): HasMany { return $this->hasMany(WarehouseTransferItem::class); }
}
