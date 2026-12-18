<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Full logical MySQL dump (schema + data) of the active database.
 * Restore is intentionally NOT available from the web UI; see docs/architecture.md
 * for the guarded restore procedure to a separate disposable database.
 */
class BackupService
{
    /**
     * Generator that yields dump SQL lines incrementally (no full in-memory string).
     *
     * @return \Generator<int, string>
     */
    public function dumpSqlLines(): \Generator
    {
        $conn = DB::connection();
        $db = $conn->getDatabaseName();
        $pdo = $conn->getPdo();
        $tables = DB::select("SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME", [$db]);

        $out = "-- iPOS Web V2 full MySQL dump\n-- database: {$db}\n-- exported_at: " . now()->toIso8601String() . "\n";
        $out .= "SET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
        yield $out;

        foreach ($tables as $row) {
            $table = (string) $row->t;
            $escaped = str_replace('`', '``', $table);
            $createRow = DB::selectOne("SHOW CREATE TABLE `{$escaped}`");
            $arr = (array) $createRow;
            $createSql = $arr['Create Table'] ?? array_values($arr)[1] ?? null;
            if (!$createSql) continue;
            yield "\n-- Table `{$table}`\nDROP TABLE IF EXISTS `{$escaped}`;\n{$createSql};\n";

            $query = DB::table($table);
            $first = (clone $query)->first();
            if ($first === null) continue;

            $columns = array_keys((array) $first);
            $colList = implode(',', array_map(fn ($c) => '`' . str_replace('`', '``', (string) $c) . '`', $columns));

            $batch = [];

            foreach ($query->cursor() as $r) {
                $vals = [];
                foreach ((array) $r as $v) {
                    if ($v === null) $vals[] = 'NULL';
                    elseif (is_int($v) || is_float($v)) $vals[] = (string) $v;
                    else $vals[] = $pdo->quote((string) $v);
                }
                $batch[] = '(' . implode(',', $vals) . ')';

                if (count($batch) >= 200) {
                    yield "INSERT INTO `{$escaped}` ({$colList}) VALUES " . implode(',', $batch) . ";\n";
                    $batch = [];
                }
            }

            if (!empty($batch)) {
                yield "INSERT INTO `{$escaped}` ({$colList}) VALUES " . implode(',', $batch) . ";\n";
            }
        }

        yield "\nSET UNIQUE_CHECKS=1;\nSET FOREIGN_KEY_CHECKS=1;\n";
    }
}
