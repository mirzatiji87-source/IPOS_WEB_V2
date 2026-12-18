<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemPrice extends Model
{
    protected $fillable = ['item_id','unit_id','min_qty','level','price','is_active'];
    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2', 'min_qty' => 'decimal:4'];
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
}
