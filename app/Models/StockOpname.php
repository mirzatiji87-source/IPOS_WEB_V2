<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $fillable = ['document_number','transaction_date','warehouse_id','status','posted_at','posted_by','approved_by','note','created_by'];
    protected $casts = ['transaction_date' => 'date', 'posted_at' => 'datetime'];
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function items(): HasMany { return $this->hasMany(StockOpnameItem::class); }
}
