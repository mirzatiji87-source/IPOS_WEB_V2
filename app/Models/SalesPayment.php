<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesPayment extends Model
{
    protected $fillable = ['document_number','transaction_date','customer_id','method','bank_id','reference','amount','status','idempotency_key','note','created_by'];
    protected $casts = ['transaction_date' => 'date'];
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function bank(): BelongsTo { return $this->belongsTo(Bank::class); }
    public function allocations(): HasMany { return $this->hasMany(SalesPaymentAllocation::class); }
}
