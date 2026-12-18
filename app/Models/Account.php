<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','name','type','normal_balance','is_active','is_control','subledger_type','notes'];
    protected $casts = ['is_active' => 'boolean', 'is_control' => 'boolean'];
}
