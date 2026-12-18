<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $fillable = ['code','prefix','current_number','padding','reset_yearly','last_period'];

    public static function next(string $code, string $prefix, int $padding = 6, bool $resetYearly = false): string
    {
        $seq = static::firstOrCreate(['code' => $code], [
            'prefix' => $prefix, 'padding' => $padding, 'reset_yearly' => $resetYearly, 'current_number' => 0,
        ]);
        $period = $resetYearly ? now()->format('Y') : null;
        if ($resetYearly && $seq->last_period !== $period) {
            $seq->current_number = 0;
            $seq->last_period = $period;
        }
        $seq->current_number++;
        $seq->prefix = $prefix;
        $seq->padding = $padding;
        $seq->save();
        return $prefix . str_pad((string) $seq->current_number, $padding, '0', STR_PAD_LEFT);
    }
}
