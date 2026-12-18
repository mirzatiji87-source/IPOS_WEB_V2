<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_code',
        'name',
        'address',
        'phone',
        'email',
        'npwp',
        'currency',
        'timezone',
        'logo_path',
        'theme_color',
        'background_path',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
    ];

    public static function current(): self
    {
        return static::firstOrCreate(
            ['company_code' => 'MAIN'],
            [
                'currency' => 'IDR',
                'timezone' => 'Asia/Jakarta',
            ]
        );
    }
}
