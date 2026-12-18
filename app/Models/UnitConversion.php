<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitConversion extends Model
{
    protected $fillable = ['item_id','from_unit_id','to_unit_id','factor'];
    protected $casts = ['factor' => 'decimal:6'];
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function fromUnit(): BelongsTo { return $this->belongsTo(Unit::class, 'from_unit_id'); }
    public function toUnit(): BelongsTo { return $this->belongsTo(Unit::class, 'to_unit_id'); }
}
