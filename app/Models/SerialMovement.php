<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerialMovement extends Model
{
    protected $fillable = ['serial_number_id','from_status','to_status','from_warehouse_id','to_warehouse_id','source_type','source_id','movement_date'];
    protected $casts = ['movement_date' => 'datetime'];
    public function serialNumber(): BelongsTo { return $this->belongsTo(SerialNumber::class); }
}
