<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingPeriod extends Model
{
    protected $fillable = ['year','month','status','processed_at','processed_by','idempotency_key','notes'];
    protected $casts = ['processed_at' => 'datetime'];
    public function snapshots(): HasMany { return $this->hasMany(PeriodSnapshot::class); }

    public static function for(int $year, int $month): self
    {
        return static::firstOrCreate(['year' => $year, 'month' => $month], ['status' => 'open']);
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
