<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointTransaction extends Model
{
    protected $fillable = ['customer_id','type','points','balance_after','source_type','source_id','idempotency_key','note'];
    protected $casts = ['points' => 'decimal:2', 'balance_after' => 'decimal:2'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
}
