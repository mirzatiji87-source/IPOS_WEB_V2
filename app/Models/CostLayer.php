<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostLayer extends Model
{
    protected $fillable = ['item_id','warehouse_id','source_type','source_id','layer_date','qty_original','qty_remaining','unit_cost','total_cost_original','is_active'];
    protected $casts = ['layer_date' => 'datetime', 'is_active' => 'boolean'];
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function allocations(): HasMany { return $this->hasMany(CostLayerAllocation::class); }
}
