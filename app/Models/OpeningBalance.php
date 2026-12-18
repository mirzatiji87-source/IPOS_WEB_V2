<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpeningBalance extends Model
{
    protected $fillable = ['account_id','customer_id','supplier_id','balance_date','debit','credit','notes'];
    protected $casts = ['balance_date' => 'date'];
    public function account(): BelongsTo { return $this->belongsTo(Account::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
}
