<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodRun extends Model
{
    protected $fillable = ['year','month','type','status','idempotency_key','error_message','started_at','finished_at','created_by'];
    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];
}
