<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockMovement extends Model
{
    protected $fillable = ['item_id','warehouse_id','unit_id','qty_base','qty_unit','conversion_factor','unit_cost','total_cost','source_type','source_id','cost_layer_id','serial_number_id','reverses_movement_id','movement_date','note','user_id','idempotency_key'];
    protected $casts = ['movement_date' => 'datetime'];
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function costLayer(): BelongsTo { return $this->belongsTo(CostLayer::class); }
    public function allocations(): HasMany { return $this->hasMany(CostLayerAllocation::class); }
}
