<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentNumberService
{
    public function next(string $code, string $prefix, int $padding = 6): string
    {
        return DB::transaction(function () use ($code, $prefix, $padding) {
            try {
                $seq = DocumentSequence::lockForUpdate()->firstOrCreate(['code' => $code], [
                    'prefix' => $prefix,
                    'padding' => $padding,
                    'current_number' => 0,
                ]);
            } catch (QueryException $e) {
                // Race: dua transaksi mencoba insert baris code yang sama sekaligus.
                // Ambil baris yang sudah dibuat oleh yang lain.
                $msg = $e->getMessage();
                if (str_contains($msg, 'Duplicate entry') || str_contains($msg, '1062')) {
                    $seq = DocumentSequence::where('code', $code)->lockForUpdate()->first();
                    if (!$seq) {
                        throw $e;
                    }
                } else {
                    throw $e;
                }
            }

            $seq->current_number++;
            $seq->prefix = $prefix;
            $seq->padding = $padding;
            $seq->save();
            return $prefix . str_pad((string) $seq->current_number, $padding, '0', STR_PAD_LEFT);
        });
    }
}
