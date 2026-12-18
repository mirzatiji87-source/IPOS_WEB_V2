<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostLayerAllocation extends Model
{
    protected $fillable = ['stock_movement_id','cost_layer_id','qty','unit_cost','total_cost'];
    public function stockMovement(): BelongsTo { return $this->belongsTo(StockMovement::class); }
    public function costLayer(): BelongsTo { return $this->belongsTo(CostLayer::class); }
}
