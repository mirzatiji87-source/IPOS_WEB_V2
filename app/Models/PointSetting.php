<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PointSetting extends Model
{
    protected $fillable = ['earn_enabled','earn_per_amount','earn_amount_basis','redeem_value_per_point','expiry_days'];
    protected $casts = ['earn_enabled' => 'boolean'];

    public static function current(): self
    {
        return static::firstOrCreate([], ['earn_enabled' => false]);
    }
}
