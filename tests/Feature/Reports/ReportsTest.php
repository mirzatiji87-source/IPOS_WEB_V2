<?php
namespace Tests\Feature\Reports;

use App\Models\Customer;
use App\Models\Item;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = \App\Models\User::where('email', 'admin@ipos.local')->firstOrFail();
    }
    private $user;

    public function test_reports_render(): void
    {
        $this->actingAs($this->user)->get('/reports/master')->assertOk();
        $this->actingAs($this->user)->get('/reports/purchasing')->assertOk();
        $this->actingAs($this->user)->get('/reports/sales')->assertOk();
        $this->actingAs($this->user)->get('/reports/receivables')->assertOk();
        $this->actingAs($this->user)->get('/reports/inventory')->assertOk();
        $this->actingAs($this->user)->get('/reports/accounting')->assertOk();
    }

    public function test_trial_balance_balanced_after_sale(): void
    {
        $item = Item::where('code', 'ITM001')->firstOrFail();
        app(StockService::class)->stockIn($item, null, '10', '7000', 'Seed', 1, '2026-01-01 00:00:00');
        $this->actingAs($this->user)->post('/sales/invoices', [
            'transaction_date' => '2026-01-02', 'customer_id' => Customer::firstOrFail()->id, 'channel' => 'backoffice',
            'items' => [['item_id' => $item->id, 'qty_unit' => 1, 'unit_price' => 10000]],
        ]);
        $svc = app(\App\Services\ReportService::class);
        $tb = $svc->trialBalance('2026-01-01', '2026-01-31');
        $this->assertTrue($tb['balanced'], 'Trial balance harus seimbang');
    }

    public function test_report_export_csv(): void
    {
        $res = $this->actingAs($this->user)->get('/reports/export/trial-balance?from=2026-01-01&to=2026-01-31');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('content-type'));
        $res2 = $this->actingAs($this->user)->get('/reports/export/sales-per-customer?from=2026-01-01&to=2026-01-31');
        $res2->assertOk();
        $this->actingAs($this->user)->get('/reports/export/unknown')->assertNotFound();
    }

    public function test_backup_download_full_sql_and_restore_rejected(): void
    {
        $res = $this->actingAs($this->user)->get('/settings/backup/download');
        $res->assertOk();
        $content = $res->streamedContent();
        $this->assertStringContainsString('CREATE TABLE `items`', $content);
        $this->assertStringContainsString('CREATE TABLE `journal_entries`', $content);
        $this->assertStringContainsString('INSERT INTO `items`', $content);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=1', $content);
        $res2 = $this->actingAs($this->user)->post('/settings/backup/restore', ['confirm' => 'WRONG']);
        $res2->assertSessionHasErrors('confirm');
        $this->actingAs($this->user)->post('/settings/backup/restore', ['confirm' => 'RESTORE'])
            ->assertRedirect();
        $this->assertDatabaseCount('items', Item::count());
    }
}
