<?php
namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    private const TEST_DATABASE = 'ipos_web_v2_test';
    private static bool $schemaReady = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSafeTestDatabase();
        if (!self::$schemaReady) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            $this->assertSafeTestDatabase();
            self::$schemaReady = true;
        } else {
            $this->truncateAll();
        }
    }

    protected function assertSafeTestDatabase(): void
    {
        $env = app()->environment();
        $connection = DB::connection()->getName();
        $db = (string) DB::connection()->getDatabaseName();
        $current = (string) (DB::selectOne('SELECT DATABASE() AS db')->db ?? '');
        $exists = (int) (DB::selectOne('SELECT COUNT(*) AS total FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [self::TEST_DATABASE])->total ?? 0);

        if ($env !== 'testing' || $connection !== 'mysql' || $db !== self::TEST_DATABASE || $current !== self::TEST_DATABASE || $exists !== 1) {
            $message = "Refusing destructive test operation: env={$env}, connection={$connection}, config_db={$db}, current_db={$current}, schema_exists={$exists}.";
            if (isset($this) && $this instanceof \PHPUnit\Framework\TestCase) {
                $this->fail($message);
            }
            throw new \RuntimeException($message);
        }
    }

    protected function truncateAll(): void
    {
        $this->assertSafeTestDatabase();
        $db = self::TEST_DATABASE;
        $tables = DB::select('SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = ?', [$db, 'BASE TABLE']);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($tables as $row) {
                $name = $row->t;
                if (in_array($name, ['migrations'], true)) {
                    continue;
                }
                DB::table($name)->truncate();
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
