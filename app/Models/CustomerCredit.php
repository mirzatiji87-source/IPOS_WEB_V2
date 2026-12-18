<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerCredit extends Model
{
    protected $fillable = ['customer_id','source_type','source_id','amount','used_amount','available_amount','currency','expires_at','status','idempotency_key','notes'];
    protected $casts = ['expires_at' => 'date'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function allocations(): HasMany { return $this->hasMany(CustomerCreditAllocation::class); }
}
