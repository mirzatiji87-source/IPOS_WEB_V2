<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Salesperson extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','name','phone','email','commission_config','is_active'];
    protected $casts = ['is_active' => 'boolean', 'commission_config' => 'array'];
}
