<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseTransferItem extends Model
{
    protected $fillable = ['warehouse_transfer_id','item_id','unit_id','qty_unit','qty_base','conversion_factor','serial_numbers'];
    public function transfer(): BelongsTo { return $this->belongsTo(WarehouseTransfer::class, 'warehouse_transfer_id'); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
