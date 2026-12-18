<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerGroup extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','name','discount_percent','price_level','is_active'];
    protected $casts = ['is_active' => 'boolean', 'discount_percent' => 'decimal:4'];
}
